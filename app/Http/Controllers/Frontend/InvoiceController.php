<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\VisaApplication;
use Illuminate\Http\Response;

/**
 * The printable invoice for a successful payment. Reached by a signed link from the
 * invoice email or the panels; "Print / Save as PDF" uses the browser's print dialog.
 */
class InvoiceController extends Controller
{
    public function __invoke(Payment $payment): Response
    {
        abort_unless($payment->hasInvoice(), 404);

        $payment->loadMissing('payable');
        /** @var Booking|VisaApplication|null $payable */
        $payable = $payment->payable;

        return response()
            ->view('invoice', [
                'payment' => $payment,
                'lines' => $payment->invoiceLines(),
                'payer' => [
                    'name' => $payable?->name ?? $payment->user?->name,
                    'email' => $payable?->email ?? $payment->user?->email,
                    'phone' => $payable?->phone ?? $payment->user?->phone,
                ],
                'reference' => $payable?->reference,
                'brand' => Setting::branding(),
                'contact' => Setting::contact(),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
