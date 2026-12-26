<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\NotifiesPeople;
use App\Notifications\PaymentReceived;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * One attempt to pay online through SSLCommerz for a booking or a visa application (the "payable").
 * A payable can have several attempts; the first one SSLCommerz confirms marks it paid.
 */
#[Fillable([
    'payable_type', 'payable_id', 'user_id', 'gateway', 'tran_id', 'invoice_number', 'amount', 'currency', 'status',
    'val_id', 'bank_tran_id', 'card_type', 'failure_reason', 'gateway_response', 'paid_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, NotifiesPeople;

    /**
     * SSLCommerz answers for a payment it has confirmed.
     *
     * @var array<int, string>
     */
    private const array VALID_STATUSES = ['VALID', 'VALIDATED'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'gateway' => 'sslcommerz',
        'currency' => 'BDT',
    ];

    /**
     * Give every attempt a unique transaction id SSLCommerz sends back to us.
     */
    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            if (blank($payment->tran_id)) {
                do {
                    $tranId = 'FNF'.now()->format('ymd').Str::upper(Str::random(10));
                } while (static::query()->where('tran_id', $tranId)->exists());

                $payment->tran_id = $tranId;
            }
        });
    }

    /**
     * The booking or visa application being paid for.
     *
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Start a new attempt to pay the full amount of a booking or visa application.
     */
    public static function startFor(Booking|VisaApplication $payable): self
    {
        $payment = $payable->payments()->create([
            'user_id' => $payable->user_id,
            'amount' => $payable->paymentAmount(),
        ]);

        return $payment->setRelation('payable', $payable);
    }

    /**
     * Open an SSLCommerz checkout for this attempt and return its page URL;
     * null when SSLCommerz is not set up or refuses, with the reason saved.
     */
    public function checkoutUrl(): ?string
    {
        $credentials = Setting::sslCommerzCredentials();

        if ($credentials === null) {
            $this->markUnsuccessful(PaymentStatus::Failed, 'Online payment is not set up.');

            return null;
        }

        /** @var Booking|VisaApplication $payable */
        $payable = $this->payable;

        try {
            $response = Http::asForm()->timeout(30)->post($credentials['session_url'], [
                'store_id' => $credentials['store_id'],
                'store_passwd' => $credentials['store_password'],
                'total_amount' => $this->amount,
                'currency' => $this->currency,
                'tran_id' => $this->tran_id,
                'success_url' => route('payments.sslcommerz.success'),
                'fail_url' => route('payments.sslcommerz.fail'),
                'cancel_url' => route('payments.sslcommerz.cancel'),
                'ipn_url' => route('payments.sslcommerz.ipn'),
                'cus_name' => $payable->name,
                'cus_email' => $payable->email,
                'cus_phone' => $payable->phone,
                'cus_add1' => 'Bangladesh',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'product_name' => Str::limit($payable->paymentDescription(), 250, ''),
                'product_category' => $payable instanceof Booking ? 'Tour package' : 'Visa processing',
                'product_profile' => 'non-physical-goods',
                'value_a' => $payable->reference,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('SSLCommerz session could not be opened', ['tran_id' => $this->tran_id, 'error' => $exception->getMessage()]);
            $this->markUnsuccessful(PaymentStatus::Failed, 'Could not reach SSLCommerz.');

            return null;
        }

        $url = $response->json('GatewayPageURL');

        if (! $response->successful() || strtoupper((string) $response->json('status')) !== 'SUCCESS' || blank($url)) {
            $reason = (string) ($response->json('failedreason') ?: 'SSLCommerz answered with HTTP '.$response->status().'.');
            Log::warning('SSLCommerz refused the payment session', ['tran_id' => $this->tran_id, 'reason' => $reason]);
            $this->markUnsuccessful(PaymentStatus::Failed, Str::limit($reason, 250));

            return null;
        }

        return (string) $url;
    }

    /**
     * Ask SSLCommerz whether the payment with this validation id really went through for this
     * transaction and amount; if so, mark the attempt and its booking paid. Safe to call twice.
     */
    public function confirmWithSslCommerz(string $valId): bool
    {
        if ($this->status === PaymentStatus::Paid) {
            return true;
        }

        $credentials = Setting::sslCommerzCredentials();

        if ($credentials === null || $valId === '') {
            return false;
        }

        try {
            $response = Http::timeout(30)->get($credentials['validation_url'], [
                'val_id' => $valId,
                'store_id' => $credentials['store_id'],
                'store_passwd' => $credentials['store_password'],
                'format' => 'json',
                'v' => 1,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('SSLCommerz validation could not be reached', ['tran_id' => $this->tran_id, 'error' => $exception->getMessage()]);

            return false;
        }

        $result = (array) $response->json();
        $currency = (string) ($result['currency_type'] ?? $result['currency'] ?? '');
        $isValid = $response->successful()
            && in_array(strtoupper((string) ($result['status'] ?? '')), self::VALID_STATUSES, true)
            && ($result['tran_id'] ?? null) === $this->tran_id
            && (int) round((float) ($result['amount'] ?? 0)) === $this->amount
            && strtoupper($currency) === $this->currency;

        if (! $isValid) {
            Log::warning('SSLCommerz did not confirm the payment', ['tran_id' => $this->tran_id, 'status' => $result['status'] ?? null]);

            return false;
        }

        $this->markPaid($valId, $result);

        return true;
    }

    /**
     * Record a confirmed payment and mark what it paid for as paid.
     *
     * @param  array<string, mixed>  $result
     */
    public function markPaid(string $valId, array $result = []): void
    {
        $wasAlreadyPaid = $this->status === PaymentStatus::Paid;

        DB::transaction(function () use ($valId, $result): void {
            $this->update([
                'status' => PaymentStatus::Paid,
                'val_id' => $valId,
                'bank_tran_id' => $result['bank_tran_id'] ?? null,
                'card_type' => $result['card_type'] ?? null,
                'failure_reason' => null,
                'gateway_response' => $result,
                'paid_at' => $this->paid_at ?? now(),
                'invoice_number' => $this->invoice_number ?? $this->nextInvoiceNumber(),
            ]);

            /** @var Booking|VisaApplication|null $payable */
            $payable = $this->payable()->lockForUpdate()->first();

            if ($payable !== null && ! $payable->isPaid()) {
                $payable->recordPayment();
            }
        });

        if (! $wasAlreadyPaid) {
            $this->notifyTraveler(new PaymentReceived($this));
            $this->notifyAdmins(new PaymentReceived($this));
        }
    }

    /**
     * The invoice number for this payment, e.g. "INV-2026-000042": the year and the payment's id,
     * so it is unique and never reused.
     */
    private function nextInvoiceNumber(): string
    {
        return sprintf('INV-%s-%06d', now()->format('Y'), $this->id);
    }

    /**
     * Whether this payment has an invoice: only successful payments do.
     */
    public function hasInvoice(): bool
    {
        return $this->status === PaymentStatus::Paid && filled($this->invoice_number);
    }

    /**
     * A link to the printable invoice. It is signed, so it opens from the email without
     * logging in, but nobody can guess the link to someone else's invoice.
     */
    public function invoiceUrl(): ?string
    {
        return $this->hasInvoice() ? URL::signedRoute('invoices.show', $this) : null;
    }

    /**
     * What the payment was for, line by line: description, quantity, unit price and amount.
     * Falls back to one line when the breakdown does not add up to what was charged.
     *
     * @return array<int, array{description: string, detail: string|null, quantity: int, unit_price: int, amount: int}>
     */
    public function invoiceLines(): array
    {
        $payable = $this->payable;
        $lines = [];

        if ($payable instanceof Booking) {
            $detail = "Booking {$payable->reference} · Travel date {$payable->travel_date->format('j M Y')}";
            $lines[] = ['description' => "{$payable->package_title} (adult)", 'detail' => $detail, 'quantity' => $payable->adults, 'unit_price' => $payable->unit_price, 'amount' => $payable->adults * $payable->unit_price];

            if ($payable->children > 0) {
                $lines[] = ['description' => "{$payable->package_title} (child)", 'detail' => null, 'quantity' => $payable->children, 'unit_price' => $payable->child_unit_price, 'amount' => $payable->children * $payable->child_unit_price];
            }

            if ($payable->infants > 0) {
                $lines[] = ['description' => "{$payable->package_title} (infant)", 'detail' => null, 'quantity' => $payable->infants, 'unit_price' => 0, 'amount' => 0];
            }
        } elseif ($payable instanceof VisaApplication) {
            $detail = "Application {$payable->reference}".($payable->travel_date ? " · Travel date {$payable->travel_date->format('j M Y')}" : '');
            $lines[] = ['description' => "{$payable->visa_name} visa processing", 'detail' => $detail, 'quantity' => $payable->travelers, 'unit_price' => $payable->unit_price, 'amount' => $payable->travelers * $payable->unit_price];
        }

        if ($lines === [] || array_sum(array_column($lines, 'amount')) !== $this->amount) {
            return [[
                'description' => $payable?->paymentDescription() ?? 'Payment',
                'detail' => $payable ? "Reference {$payable->reference}" : null,
                'quantity' => 1,
                'unit_price' => $this->amount,
                'amount' => $this->amount,
            ]];
        }

        return $lines;
    }

    /**
     * Record a failed or cancelled attempt; a paid attempt is never changed.
     */
    public function markUnsuccessful(PaymentStatus $status, ?string $reason = null): void
    {
        if ($this->status !== PaymentStatus::Pending) {
            return;
        }

        $this->update(['status' => $status, 'failure_reason' => $reason]);
    }

    /**
     * The way the customer paid, e.g. "bKash" or "Visa card", read from SSLCommerz's
     * card type ("BKASH-BKash", "VISA-Dutch Bangla"); null before a payment is made.
     */
    public function methodName(): ?string
    {
        return self::methodNameFor($this->card_type);
    }

    public static function methodNameFor(?string $cardType): ?string
    {
        if (blank($cardType)) {
            return null;
        }

        $code = strtoupper(Str::before($cardType, '-'));

        return match (true) {
            str_contains($code, 'BKASH') => 'bKash',
            str_contains($code, 'NAGAD') => 'Nagad',
            str_contains($code, 'UPAY') => 'Upay',
            str_contains($code, 'TAP') => 'Tap',
            str_contains($code, 'OKWALLET') => 'OK Wallet',
            str_contains($code, 'DBBLMOBILE'), str_contains($code, 'ROCKET') => 'Rocket',
            str_contains($code, 'VISA') => 'Visa card',
            str_contains($code, 'MASTER') => 'Mastercard',
            str_contains($code, 'AMEX') => 'American Express',
            str_contains($code, 'UNIONPAY') => 'UnionPay',
            str_contains($code, 'IB') || str_contains($code, 'BANK') => 'Internet banking',
            default => trim(Str::after($cardType, '-')) ?: $cardType,
        };
    }

    /**
     * Details from SSLCommerz that help an admin trace a payment; signatures
     * and other internal fields are left out.
     *
     * @return array<string, string>
     */
    public function gatewayDetails(): array
    {
        $labels = [
            'tran_date' => 'Gateway time',
            'card_type' => 'Card type',
            'card_no' => 'Card / account',
            'card_issuer' => 'Issuer',
            'card_brand' => 'Brand',
            'card_issuer_country' => 'Issuer country',
            'currency_type' => 'Currency',
            'currency_amount' => 'Charged amount',
            'store_amount' => 'Amount after fees',
            'risk_title' => 'Risk check',
        ];

        return collect($labels)
            ->filter(fn (string $label, string $key) => filled($this->gateway_response[$key] ?? null) && is_scalar($this->gateway_response[$key]))
            ->mapWithKeys(fn (string $label, string $key) => [$label => Str::limit((string) $this->gateway_response[$key], 120)])
            ->all();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'gateway_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
