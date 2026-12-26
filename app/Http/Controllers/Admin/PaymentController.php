<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentFilterRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /**
     * Online payments for bookings and visa applications, newest first.
     */
    public function index(PaymentFilterRequest $request): Response
    {
        $status = $request->status();
        $type = $request->type();
        $search = $request->search();

        $payments = Payment::query()
            ->with(['payable' => fn (MorphTo $morphTo) => $morphTo->morphWith([Booking::class => ['tourPackage']])])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($type !== 'all', fn (Builder $query) => $query->where(
                'payable_type',
                (new ($type === 'visa' ? VisaApplication::class : Booking::class))->getMorphClass(),
            ))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('tran_id', 'like', "%{$search}%")
                        ->orWhere('bank_tran_id', 'like', "%{$search}%")
                        ->orWhere('card_type', 'like', "%{$search}%")
                        ->orWhereHasMorph('payable', [Booking::class, VisaApplication::class], function (Builder $query, string $morphType) use ($search) {
                            $query->where(function (Builder $query) use ($search, $morphType) {
                                $query->where('reference', 'like', "%{$search}%")
                                    ->orWhere('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%")
                                    ->orWhere($morphType === Booking::class ? 'package_title' : 'visa_name', 'like', "%{$search}%");
                            });
                        });
                });
            })
            ->orderByRaw('coalesce(paid_at, created_at) desc')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Payment $payment) => self::present($payment));

        $counts = Payment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $paid = Payment::query()->where('status', PaymentStatus::Paid);

        return Inertia::render('Admin/Payments', [
            'payments' => $payments,
            'filters' => ['status' => $status, 'type' => $type, 'search' => $search],
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $case) => [
                    $case->value => (int) ($counts[$case->value] ?? 0),
                ]),
            ],
            'summary' => [
                'collected' => (int) (clone $paid)->sum('amount'),
                'this_month' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'paid' => (int) ($counts[PaymentStatus::Paid->value] ?? 0),
                'failed' => (int) ($counts[PaymentStatus::Failed->value] ?? 0) + (int) ($counts[PaymentStatus::Cancelled->value] ?? 0),
            ],
        ]);
    }

    /**
     * One payment attempt with what SSLCommerz reported about it.
     */
    public function show(Payment $payment): Response
    {
        $payment->load(['payable', 'user']);

        return Inertia::render('Admin/PaymentDetails', [
            'payment' => [
                ...self::present($payment),
                'val_id' => $payment->val_id,
                'currency' => $payment->currency,
                'gateway' => $payment->gateway,
                'started_at' => $payment->created_at->format('j M Y, g:i A'),
                'reason' => $payment->failure_reason,
                'details' => $payment->gatewayDetails(),
                'account' => $payment->user ? [
                    'name' => $payment->user->name,
                    'email' => $payment->user->email,
                    'url' => route('admin.travelers.show', $payment->user, absolute: false),
                ] : null,
            ],
        ]);
    }

    /**
     * A payment as listed in the admin panel: who paid, for what, how and when.
     *
     * @return array<string, mixed>
     */
    public static function present(Payment $payment): array
    {
        $payable = $payment->payable;
        $isVisa = $payable instanceof VisaApplication;

        return [
            'id' => $payment->id,
            'tran_id' => $payment->tran_id,
            'invoice_number' => $payment->invoice_number,
            'invoice_url' => $payment->invoiceUrl(),
            'bank_tran_id' => $payment->bank_tran_id,
            'amount' => $payment->amount,
            'status' => $payment->status->value,
            'status_label' => $payment->status->label(),
            'method' => $payment->methodName(),
            'payer' => $payable ? [
                'name' => $payable->name,
                'email' => $payable->email,
                'phone' => $payable->phone,
            ] : null,
            'for' => match (true) {
                $payable instanceof Booking => [
                    'type' => 'booking',
                    'title' => $payable->package_title,
                    'reference' => $payable->reference,
                    'url' => route('admin.bookings.show', $payable, absolute: false),
                ],
                $isVisa => [
                    'type' => 'visa',
                    'title' => $payable->visa_name,
                    'reference' => $payable->reference,
                    'url' => route('admin.visa-applications.show', $payable, absolute: false),
                ],
                default => null,
            },
            'date' => ($payment->paid_at ?? $payment->created_at)->format('j M Y, g:i A'),
            'ago' => ($payment->paid_at ?? $payment->created_at)->diffForHumans(),
        ];
    }
}
