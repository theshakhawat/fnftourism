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

class AdminPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admins_can_see_payments(): void
    {
        $payment = Payment::factory()->paid()->create();

        $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.payments.index'))->assertRedirect(route('user.dashboard'));
        $this->actingAs(User::factory()->create())->get(route('admin.payments.show', $payment))->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_sees_who_paid_for_what_how_and_when(): void
    {
        $booking = Booking::factory()->create(['name' => 'Karim Uddin', 'package_title' => "Cox's Bazar Beach Holiday"]);
        $visa = VisaApplication::factory()->create(['name' => 'Rina Akter', 'visa_name' => 'Thailand – Tourist Visa']);
        Payment::factory()->paid()->for($booking, 'payable')->create(['amount' => 25000, 'paid_at' => now()->subHour()]);
        Payment::factory()->paid()->for($visa, 'payable')->create(['amount' => 7000, 'card_type' => 'VISA-Dutch Bangla', 'paid_at' => now()]);
        Payment::factory()->for($booking, 'payable')->create(['status' => PaymentStatus::Failed, 'amount' => 25000]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Payments')
                ->where('filters.status', 'paid')
                ->where('payments.total', 2)
                ->where('summary.collected', 32000)
                ->where('summary.paid', 2)
                ->where('summary.failed', 1)
                ->where('counts.all', 3)
                ->where('payments.data.0.payer.name', 'Rina Akter')
                ->where('payments.data.0.method', 'Visa card')
                ->where('payments.data.0.for.type', 'visa')
                ->where('payments.data.0.for.url', route('admin.visa-applications.show', $visa, absolute: false))
                ->where('payments.data.1.for.title', "Cox's Bazar Beach Holiday")
                ->where('payments.data.1.method', 'bKash')
            );
    }

    public function test_payments_can_be_filtered_and_searched(): void
    {
        $booking = Booking::factory()->create(['name' => 'Karim Uddin']);
        $visa = VisaApplication::factory()->create(['name' => 'Rina Akter']);
        Payment::factory()->paid()->for($booking, 'payable')->create();
        Payment::factory()->paid()->for($visa, 'payable')->create();
        Payment::factory()->for($visa, 'payable')->create(['status' => PaymentStatus::Cancelled]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['type' => 'visa', 'status' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->where('payments.total', 2));

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['search' => 'karim']))
            ->assertInertia(fn (Assert $page) => $page->where('payments.total', 1)->where('payments.data.0.payer.name', 'Karim Uddin'));

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['search' => $visa->reference, 'status' => 'cancelled']))
            ->assertInertia(fn (Assert $page) => $page->where('payments.total', 1));
    }

    public function test_admin_sees_one_payment_without_internal_gateway_fields(): void
    {
        $payment = Payment::factory()->paid()->create([
            'bank_tran_id' => 'BANK123',
            'gateway_response' => ['card_no' => '01711XXXX11', 'card_issuer' => 'BKash Mobile Banking', 'verify_sign' => 'secret-signature', 'risk_title' => 'Safe'],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PaymentDetails')
                ->where('payment.bank_tran_id', 'BANK123')
                ->where('payment.details', ['Card / account' => '01711XXXX11', 'Issuer' => 'BKash Mobile Banking', 'Risk check' => 'Safe'])
            )
            ->assertDontSee('secret-signature');
    }

    public function test_payment_methods_get_readable_names(): void
    {
        $this->assertSame('bKash', Payment::methodNameFor('BKASH-BKash'));
        $this->assertSame('Nagad', Payment::methodNameFor('NAGAD-Nagad'));
        $this->assertSame('Rocket', Payment::methodNameFor('DBBLMOBILEB-Dbbl Mobile Banking'));
        $this->assertSame('Mastercard', Payment::methodNameFor('MASTER-City Bank'));
        $this->assertNull(Payment::methodNameFor(null));
    }
}
