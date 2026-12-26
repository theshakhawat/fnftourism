<?php

namespace Tests\Feature\Frontend;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\VisaApplication;
use App\Notifications\PaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $traveler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->traveler = User::factory()->create(['name' => 'Nusrat Jahan']);
    }

    private function paidBooking(): Payment
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->traveler->id,
            'package_title' => 'Sundarbans Adventure',
            'name' => 'Nusrat Jahan',
            'adults' => 2,
            'children' => 1,
            'infants' => 0,
            'unit_price' => 10000,
            'child_unit_price' => 7000,
            'estimated_total' => 27000,
        ]);
        $payment = Payment::startFor($booking);
        $payment->markPaid('VAL-1', ['card_type' => 'BKASH-BKash']);

        return $payment->fresh();
    }

    public function test_a_confirmed_payment_gets_an_invoice_number_once(): void
    {
        $payment = $this->paidBooking();

        $this->assertSame(sprintf('INV-%s-%06d', now()->format('Y'), $payment->id), $payment->invoice_number);

        $payment->markPaid('VAL-1');
        $this->assertSame($payment->invoice_number, $payment->fresh()->invoice_number);
    }

    public function test_unpaid_payments_have_no_invoice(): void
    {
        $payment = Payment::startFor(Booking::factory()->create(['user_id' => $this->traveler->id]));

        $this->assertNull($payment->invoiceUrl());
        $this->get(URL::signedRoute('invoices.show', $payment))->assertNotFound();
    }

    public function test_invoice_page_shows_the_breakdown_from_the_signed_link(): void
    {
        $payment = $this->paidBooking();

        $this->get($payment->invoiceUrl())
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSeeInOrder([
                $payment->invoice_number,
                'Nusrat Jahan',
                'Sundarbans Adventure (adult)', 'BDT 10,000', '2', 'BDT 20,000',
                'Sundarbans Adventure (child)', 'BDT 7,000', '1', 'BDT 7,000',
                'Total', 'BDT 27,000',
            ])
            ->assertSee('bKash');
    }

    public function test_invoice_link_cannot_be_guessed(): void
    {
        $payment = $this->paidBooking();

        $this->get(route('invoices.show', $payment))->assertForbidden();
        $this->get(route('invoices.show', $payment).'?signature=guess')->assertForbidden();
    }

    public function test_visa_invoice_charges_every_traveler(): void
    {
        $application = VisaApplication::factory()->create([
            'user_id' => $this->traveler->id,
            'visa_name' => 'Thailand – Tourist Visa',
            'travelers' => 3,
            'unit_price' => 5000,
        ]);
        $payment = Payment::startFor($application);
        $payment->markPaid('VAL-2');

        $this->assertSame([[
            'description' => 'Thailand – Tourist Visa visa processing',
            'detail' => "Application {$application->reference} · Travel date {$application->travel_date->format('j M Y')}",
            'quantity' => 3,
            'unit_price' => 5000,
            'amount' => 15000,
        ]], $payment->fresh()->invoiceLines());
    }

    public function test_the_traveler_is_emailed_the_invoice_and_admins_are_not(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $payment = $this->paidBooking();

        Notification::assertSentTo($this->traveler, PaymentReceived::class, function (PaymentReceived $notification, array $channels) use ($payment) {
            $mail = $notification->toMail($this->traveler);

            return $channels === ['database', 'mail']
                && $mail->subject === "Payment received: invoice {$payment->invoice_number}"
                && str_contains($mail->viewData['actionUrl'], '/payments/invoices/'.$payment->id)
                && $mail->viewData['details']['Total paid'] === 'BDT 27,000';
        });
        Notification::assertSentTo($admin, PaymentReceived::class, fn ($notification, array $channels) => $channels === ['database']);
    }

    public function test_panels_link_to_the_invoice(): void
    {
        $payment = $this->paidBooking();

        $this->actingAs($this->traveler)
            ->get(route('user.payments.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('payments.data.0.invoice_number', $payment->invoice_number)
                ->where('payments.data.0.invoice_url', fn (string $url) => str_contains($url, 'signature='))
            );

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.payments.show', $payment))
            ->assertInertia(fn (Assert $page) => $page->where('payment.invoice_number', $payment->invoice_number));
    }
}
