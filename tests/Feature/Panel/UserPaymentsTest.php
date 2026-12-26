<?php

namespace Tests\Feature\Panel;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_travelers_see_their_own_payments_and_whether_they_went_through(): void
    {
        $traveler = User::factory()->create();
        $booking = Booking::factory()->for($traveler)->create(['package_title' => "Cox's Bazar Beach Holiday"]);
        $visa = VisaApplication::factory()->for($traveler)->create(['visa_name' => 'Thailand – Tourist Visa']);
        Payment::factory()->for($booking, 'payable')->for($traveler)->create([
            'status' => PaymentStatus::Failed, 'failure_reason' => 'Card declined by the bank.', 'created_at' => now()->subDay(),
        ]);
        Payment::factory()->paid()->for($visa, 'payable')->for($traveler)->create(['amount' => 7000, 'paid_at' => now()]);
        Payment::factory()->paid()->create(['amount' => 99000]);

        $this->actingAs($traveler)
            ->get(route('user.payments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Payments')
                ->where('payments.total', 2)
                ->where('totalPaid', 7000)
                ->where('counts.paid', 1)
                ->where('counts.failed', 1)
                ->where('payments.data.0.status_label', 'Successful')
                ->where('payments.data.0.method', 'bKash')
                ->where('payments.data.0.for.url', route('user.visa-applications.show', $visa, absolute: false))
                ->where('payments.data.0.can_pay_again', false)
                ->where('payments.data.1.status', 'failed')
                ->where('payments.data.1.reason', 'Card declined by the bank.')
                ->where('payments.data.1.for.title', "Cox's Bazar Beach Holiday")
            );
    }

    public function test_payments_can_be_filtered_by_result(): void
    {
        $traveler = User::factory()->create();
        Payment::factory()->paid()->for($traveler)->create();
        Payment::factory()->for($traveler)->create(['status' => PaymentStatus::Cancelled]);

        $this->actingAs($traveler)
            ->get(route('user.payments.index', ['status' => 'cancelled']))
            ->assertInertia(fn (Assert $page) => $page->where('payments.total', 1)->where('payments.data.0.status', 'cancelled'));

        $this->actingAs($traveler)
            ->get(route('user.payments.index', ['status' => 'refunded']))
            ->assertSessionHasErrors('status');
    }

    public function test_only_signed_in_travelers_have_a_payments_page(): void
    {
        $this->get(route('user.payments.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->get(route('user.payments.index'))->assertRedirect(route('admin.dashboard'));
    }
}
