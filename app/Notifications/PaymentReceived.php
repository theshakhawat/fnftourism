<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the traveler their payment went through, with the invoice by email,
 * and the admins that money came in. Shown in each panel's notification bell.
 */
class PaymentReceived extends TravelerUpdate
{
    public function __construct(public Payment $payment) {}

    protected function isEmailed(): bool
    {
        return true;
    }

    /**
     * Admins only see it in their bell; the traveler also gets the invoice by email.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->isAdmin() ? ['database'] : parent::via($notifiable);
    }

    public function toMail(User $notifiable): MailMessage
    {
        $payment = $this->payment;
        /** @var Booking|VisaApplication|null $payable */
        $payable = $payment->payable;
        $details = [
            'Invoice number' => (string) $payment->invoice_number,
            'Date' => $payment->paid_at->format('j F Y, g:i A'),
        ];

        foreach ($payment->invoiceLines() as $line) {
            $details[$line['quantity'] > 1 ? "{$line['description']} × {$line['quantity']}" : $line['description']] = self::money($line['amount']);
        }

        $details += array_filter([
            'Reference' => $payable?->reference,
            'Paid with' => $payment->methodName(),
            'Transaction ID' => $payment->tran_id,
            'Total paid' => self::money($payment->amount),
        ], fn ($value) => filled($value));

        return $this->travelerMail($notifiable, "Payment received: invoice {$payment->invoice_number}", [
            'status' => 'Paid',
            'tone' => 'success',
            'heading' => 'Thank you for your payment',
            'intro' => ['We received your online payment of **'.self::money($payment->amount).'**. Here is your invoice:'],
            'details' => $details,
            'action_text' => 'Download invoice',
            'action_url' => (string) $payment->invoiceUrl(),
            'outro' => ['Use "Print / Save as PDF" on the invoice page to keep a copy. You can also find it any time under Payments in your account.'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payment = $this->payment;
        /** @var Booking|VisaApplication|null $payable */
        $payable = $payment->payable;
        $amount = self::money($payment->amount);
        $forWhat = match (true) {
            $payable instanceof Booking => "booking {$payable->reference} ({$payable->package_title})",
            $payable instanceof VisaApplication => "visa application {$payable->reference} ({$payable->visa_name})",
            default => 'a booking',
        };
        $method = $payment->methodName();
        $isAdmin = $notifiable->isAdmin();

        return [
            'kind' => 'payment',
            'payment_id' => $payment->id,
            ...match (true) {
                $payable instanceof Booking => ['booking_id' => $payable->id],
                $payable instanceof VisaApplication => ['visa_application_id' => $payable->id],
                default => [],
            },
            'invoice_number' => $payment->invoice_number,
            'title' => $isAdmin
                ? "Payment of {$amount} received"
                : "Your payment of {$amount} was successful",
            'body' => ($isAdmin ? ($payment->user?->name ?? 'A traveler').' paid for ' : 'Paid for ')
                .$forWhat.($method ? " with {$method}" : '').'.',
            'sender' => $isAdmin ? $payment->user?->name : null,
            'url' => $isAdmin
                ? route('admin.payments.show', $payment, absolute: false)
                : match (true) {
                    $payable instanceof Booking => route('user.bookings.show', $payable, absolute: false),
                    $payable instanceof VisaApplication => route('user.visa-applications.show', $payable, absolute: false),
                    default => route('user.payments.index', absolute: false),
                },
        ];
    }
}
