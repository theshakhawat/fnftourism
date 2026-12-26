<?php

namespace Tests\Feature\Panel;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingNote;
use App\Models\TourPackage;
use App\Models\User;
use App\Notifications\BookingRequested;
use App\Notifications\BookingStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_bookings_with_counts_per_status(): void
    {
        Booking::factory()->count(2)->create();
        Booking::factory()->confirmed()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Bookings')
                ->has('bookings.data', 3)
                ->where('counts', ['all' => 3, 'pending' => 2, 'contacted' => 0, 'confirmed' => 1, 'cancelled' => 0])
                ->where('notifications.pendingBookings', 2)
            );
    }

    public function test_bookings_can_be_filtered_and_searched(): void
    {
        Booking::factory()->create(['name' => 'Tanvir Ahmed']);
        $confirmed = Booking::factory()->confirmed()->create(['name' => 'Nusrat Jahan']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['status' => 'confirmed']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.name', 'Nusrat Jahan')
            );

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['search' => $confirmed->reference]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.reference', $confirmed->reference)
            );
    }

    public function test_opening_a_booking_marks_its_notification_as_read(): void
    {
        $booking = Booking::factory()->for(TourPackage::factory()->create(['title' => 'Nepal Explorer']))->create();
        $this->admin->notify(new BookingRequested($booking));

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/BookingDetails')
                ->where('booking.reference', $booking->reference)
                ->where('booking.package', 'Nepal Explorer')
                ->where('booking.package_url', route('packages.show', $booking->tourPackage, absolute: false))
            );

        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_admin_can_confirm_and_cancel_a_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed'])
            ->assertInertiaFlash('success', "Booking {$booking->reference} is now Confirmed.");

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'cancelled']);

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'paid'])
            ->assertSessionHasErrors('status');
    }

    public function test_marking_a_booking_contacted_does_not_email_the_traveler(): void
    {
        Notification::fake();
        $booking = Booking::factory()->create(['user_id' => User::factory()]);

        $this->actingAs($this->admin)->patch(route('admin.bookings.update', $booking), ['status' => 'contacted']);

        $this->assertSame(BookingStatus::Contacted, $booking->refresh()->status);
        Notification::assertNotSentTo($booking->user, BookingStatusChanged::class);
    }

    public function test_admin_can_add_and_delete_follow_up_notes(): void
    {
        $booking = Booking::factory()->create();
        $othersNote = BookingNote::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.notes.store', $booking), ['body' => 'Called, call again tomorrow'])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.bookings.notes.store', $booking), ['body' => ' '])->assertSessionHasErrors('body');

        $this->get(route('admin.bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page
                ->has('notes', 1)
                ->where('notes.0.body', 'Called, call again tomorrow')
                ->where('notes.0.author', $this->admin->name)
            );

        $this->delete(route('admin.bookings.notes.destroy', [$booking, $othersNote]))->assertNotFound();
        $this->delete(route('admin.bookings.notes.destroy', [$booking, $booking->notes()->sole()]));
        $this->assertSame(0, $booking->notes()->count());
        $this->assertModelExists($othersNote);
    }

    public function test_bookings_can_be_exported_with_the_current_filter(): void
    {
        $booking = Booking::factory()->confirmed()->create(['name' => '=HYPERLINK("http://evil.test")', 'phone' => '01712345678']);
        BookingNote::factory()->for($booking)->create(['body' => 'Wants a sea view']);
        $pending = Booking::factory()->create();

        $csv = $this->actingAs($this->admin)
            ->get(route('admin.bookings.export', ['status' => 'confirmed']))
            ->assertOk()
            ->assertDownload('bookings-'.now()->format('Y-m-d').'.csv')
            ->streamedContent();

        $this->assertStringContainsString($booking->reference, $csv);
        $this->assertStringContainsString('01712-345678', $csv);
        $this->assertStringContainsString('Wants a sea view', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString($pending->reference, $csv);
    }

    public function test_deleting_a_booking_also_removes_its_notifications(): void
    {
        $booking = Booking::factory()->create();
        $this->admin->notify(new BookingRequested($booking));

        $this->actingAs($this->admin)
            ->delete(route('admin.bookings.destroy', $booking))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertModelMissing($booking);
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_travelers_cannot_see_bookings(): void
    {
        $booking = Booking::factory()->create();
        $traveler = User::factory()->create();

        $this->actingAs($traveler)->get(route('admin.bookings.export'))->assertRedirect(route('user.dashboard'));
        $this->actingAs($traveler)->post(route('admin.bookings.notes.store', $booking), ['body' => 'Hi'])->assertRedirect(route('user.dashboard'));
        $this->actingAs($traveler)->get(route('admin.bookings.index'))->assertRedirect(route('user.dashboard'));
        $this->actingAs($traveler)->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed'])
            ->assertRedirect(route('user.dashboard'));

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }
}
