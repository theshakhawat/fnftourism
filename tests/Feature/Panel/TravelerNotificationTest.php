<?php

namespace Tests\Feature\Panel;

use App\Enums\BookingStatus;
use App\Enums\VisaApplicationStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\User;
use App\Models\VisaApplicant;
use App\Models\VisaApplication;
use App\Notifications\BookingPlaced;
use App\Notifications\BookingStatusChanged;
use App\Notifications\PaymentReceived;
use App\Notifications\VisaApplicationStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TravelerNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $traveler;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->traveler = User::factory()->create(['name' => 'Nusrat Jahan']);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_placing_a_booking_notifies_the_traveler_in_their_panel(): void
    {
        $tourPackage = TourPackage::factory()->create();

        $this->actingAs($this->traveler)->post(route('packages.bookings.store', $tourPackage), [
            'travel_date' => now()->addMonth()->toDateString(),
            'adults' => 2,
            'children' => 0,
            'infants' => 0,
            'name' => 'Nusrat Jahan',
            'email' => $this->traveler->email,
            'phone' => '01811111111',
        ]);

        $notification = $this->traveler->notifications()->sole();
        $booking = Booking::query()->sole();

        $this->assertSame(BookingPlaced::class, $notification->type);
        $this->assertSame("Booking {$booking->reference} received", $notification->data['title']);
        $this->assertSame("/dashboard/bookings/{$booking->reference}", $notification->data['url']);
    }

    public function test_bell_shows_the_travelers_five_newest_notifications(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id]);

        foreach (range(1, 6) as $i) {
            $this->traveler->notify(new BookingPlaced($booking));
        }

        $this->actingAs($this->traveler)
            ->get(route('user.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.base', '/dashboard/notifications')
                ->where('notifications.unread', 6)
                ->has('notifications.latest', 5)
                ->where('notifications.latest.0.kind', 'booking')
            );
    }

    public function test_traveler_can_list_open_and_clear_their_notifications(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id]);
        $this->traveler->notify(new BookingPlaced($booking));
        $this->traveler->notify(new BookingPlaced($booking));
        $this->admin->notify(new BookingPlaced($booking));
        $notification = $this->traveler->notifications()->first();

        $this->actingAs($this->traveler)
            ->get(route('user.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Notifications')
                ->has('items.data', 2)
                ->where('counts.unread', 2)
            );

        $this->actingAs($this->traveler)
            ->get(route('user.notifications.show', $notification->id))
            ->assertRedirect("/dashboard/bookings/{$booking->reference}");
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->traveler)->post(route('user.notifications.read-all'));
        $this->assertSame(0, $this->traveler->unreadNotifications()->count());
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
    }

    public function test_traveler_cannot_open_someone_elses_notification(): void
    {
        $this->admin->notify(new BookingPlaced(Booking::factory()->create()));

        $this->actingAs($this->traveler)
            ->get(route('user.notifications.show', $this->admin->notifications()->sole()->id))
            ->assertNotFound();
    }

    public function test_a_successful_payment_notifies_the_traveler_and_the_admins(): void
    {
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id, 'package_title' => 'Cox\'s Bazar Escape']);
        $payment = Payment::startFor($booking);

        $payment->markPaid('VAL-1', ['card_type' => 'BKASH-BKash']);
        $payment->markPaid('VAL-1', ['card_type' => 'BKASH-BKash']);

        $travelerPayment = $this->traveler->notifications()->where('type', PaymentReceived::class)->sole();
        $adminPayment = $this->admin->notifications()->where('type', PaymentReceived::class)->sole();

        $this->assertStringStartsWith('Your payment of BDT', $travelerPayment->data['title']);
        $this->assertStringContainsString('with bKash', $travelerPayment->data['body']);
        $this->assertSame("/dashboard/bookings/{$booking->reference}", $travelerPayment->data['url']);
        $this->assertStringStartsWith('Payment of BDT', $adminPayment->data['title']);
        $this->assertSame("/admin/payments/{$payment->id}", $adminPayment->data['url']);
    }

    public function test_paying_for_a_booking_confirms_it_and_emails_the_traveler(): void
    {
        Notification::fake();
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id]);

        Payment::startFor($booking)->markPaid('VAL-1');

        Notification::assertSentTo($this->traveler, BookingStatusChanged::class, function (BookingStatusChanged $notification, array $channels) {
            $mail = $notification->toMail($this->traveler);

            return $channels === ['database', 'mail']
                && $mail->subject === "Your booking {$notification->booking->reference} is confirmed"
                && $mail->viewData['status'] === 'Confirmed'
                && $mail->viewData['details']['Payment'] === 'Paid';
        });
    }

    public function test_admin_confirming_a_booking_emails_the_traveler_once(): void
    {
        Notification::fake();
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id]);

        $this->actingAs($this->admin)->put(route('admin.bookings.update', $booking), ['status' => 'confirmed']);
        $this->actingAs($this->admin)->put(route('admin.bookings.update', $booking), ['status' => 'confirmed']);
        $this->actingAs($this->admin)->put(route('admin.bookings.update', $booking), ['status' => 'pending']);

        Notification::assertSentToTimes($this->traveler, BookingStatusChanged::class, 1);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_visa_processing_email_lists_the_application_details(): void
    {
        Notification::fake();
        $application = VisaApplication::factory()->create([
            'user_id' => $this->traveler->id,
            'visa_name' => 'Thailand – Tourist Visa',
            'travelers' => 2,
            'travel_date' => '2027-02-10',
        ]);
        VisaApplicant::factory()->for($application)->create(['position' => 1, 'name' => 'Nusrat Jahan']);
        VisaApplicant::factory()->for($application)->create(['position' => 2, 'name' => 'Arif Hasan']);

        Payment::startFor($application)->markPaid('VAL-2');

        $this->assertSame(VisaApplicationStatus::Processing, $application->fresh()->status);
        Notification::assertSentTo($this->traveler, VisaApplicationStatusChanged::class, function (VisaApplicationStatusChanged $notification) use ($application) {
            $mail = $notification->toMail($this->traveler);
            $details = $mail->viewData['details'];

            return $mail->subject === "Visa processing started for {$application->reference}"
                && $details['Visa'] === 'Thailand – Tourist Visa'
                && $details['Number of travelers'] === '2 travelers'
                && $details['Travelers'] === 'Nusrat Jahan, Arif Hasan'
                && $details['Planned travel date'] === 'Wednesday, 10 February 2027';
        });
    }

    public function test_admin_approving_a_visa_emails_the_traveler(): void
    {
        Notification::fake();
        $application = VisaApplication::factory()->processing()->create(['user_id' => $this->traveler->id, 'visa_name' => 'Thailand – Tourist Visa']);

        $this->actingAs($this->admin)->put(route('admin.visa-applications.update', $application), ['status' => 'approved']);

        Notification::assertSentTo($this->traveler, VisaApplicationStatusChanged::class, function (VisaApplicationStatusChanged $notification) {
            $mail = $notification->toMail($this->traveler);

            return $mail->subject === 'Your Thailand – Tourist Visa visa is approved'
                && $notification->toArray($this->traveler)['status'] === 'approved';
        });
    }

    public function test_traveler_emails_render_with_the_site_template(): void
    {
        $application = VisaApplication::factory()->processing()->create(['user_id' => $this->traveler->id, 'visa_name' => 'Thailand – Tourist Visa']);

        $html = (string) (new VisaApplicationStatusChanged($application))->toMail($this->traveler)->render();

        $this->assertStringContainsString('Your visa processing has started', $html);
        $this->assertStringContainsString('Hello Nusrat Jahan', $html);
        $this->assertStringContainsString($application->reference, $html);
        $this->assertStringContainsString('View my application', $html);
        $this->assertStringContainsString('#16904a', $html);
    }
}
