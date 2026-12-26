<?php

namespace App\Http\Controllers\User;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\VisaApplication;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /**
     * Every online payment the traveler made or started, newest first, so they can
     * see whether it went through, failed, was cancelled or is still waiting.
     */
    public function index(Request $request): Response
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::in(['all', ...array_column(PaymentStatus::cases(), 'value')])],
        ])['status'] ?? 'all';

        $mine = Payment::query()->whereBelongsTo($request->user());

        $payments = (clone $mine)
            ->with('payable')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByRaw('coalesce(paid_at, created_at) desc')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Payment $payment) => $this->present($payment));

        $counts = (clone $mine)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('User/Payments', [
            'payments' => $payments,
            'filters' => ['status' => $status],
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $case) => [
                    $case->value => (int) ($counts[$case->value] ?? 0),
                ]),
            ],
            'totalPaid' => (int) (clone $mine)->where('status', PaymentStatus::Paid)->sum('amount'),
        ]);
    }

    /**
     * A payment as the traveler sees it: what it was for, the result and what to do next.
     *
     * @return array<string, mixed>
     */
    private function present(Payment $payment): array
    {
        $payable = $payment->payable;

        return [
            'id' => $payment->id,
            'tran_id' => $payment->tran_id,
            'invoice_number' => $payment->invoice_number,
            'invoice_url' => $payment->invoiceUrl(),
            'amount' => $payment->amount,
            'status' => $payment->status->value,
            'status_label' => $payment->status === PaymentStatus::Paid ? 'Successful' : $payment->status->label(),
            'method' => $payment->methodName(),
            'reason' => $payment->status === PaymentStatus::Paid ? null : $payment->failure_reason,
            'date' => ($payment->paid_at ?? $payment->created_at)->format('j M Y, g:i A'),
            'for' => match (true) {
                $payable instanceof Booking => [
                    'type' => 'booking',
                    'title' => $payable->package_title,
                    'reference' => $payable->reference,
                    'url' => route('user.bookings.show', $payable, absolute: false),
                ],
                $payable instanceof VisaApplication => [
                    'type' => 'visa',
                    'title' => $payable->visa_name,
                    'reference' => $payable->reference,
                    'url' => route('user.visa-applications.show', $payable, absolute: false),
                ],
                default => null,
            },
            // A failed or cancelled attempt can be tried again from the booking or application page.
            'can_pay_again' => $payment->status !== PaymentStatus::Paid
                && ($payable instanceof Booking || $payable instanceof VisaApplication)
                && $payable->canBePaidOnline(),
        ];
    }
}
