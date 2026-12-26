<?php

namespace Tests\Feature\Panel;

use App\Enums\BookingStatus;
use App\Enums\ContactSubject;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\User;
use App\Models\VisaApplication;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_traveler_sees_the_user_dashboard(): void
    {
        $user = User::factory()->create(['phone' => '01712000000']);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Dashboard')
                ->where('account.email', $user->email)
                ->where('account.phone', '01712000000')
                ->has('recommendedPackages')
            );
    }

    public function test_user_dashboard_shows_only_the_travelers_own_bookings(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $user->id]);
        Booking::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentBookings', 1)
                ->where('recentBookings.0.reference', $booking->reference)
                ->where('recentBookings.0.status', 'pending')
            );
    }

    public function test_traveler_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_sees_the_admin_dashboard(): void
    {
        $this->freezeTime();

        User::factory()->count(3)->create();
        User::factory()->create(['created_at' => now()->subDays(20)]);
        ContactMessage::factory()->count(2)->create(['subject' => ContactSubject::VisaAssistance]);
        ContactMessage::factory()->create(['read_at' => now(), 'subject' => ContactSubject::General]);
        Booking::factory()->create(['package_title' => 'Bali Island Holiday']);
        Booking::factory()->create(['package_title' => 'Bali Island Holiday', 'status' => BookingStatus::Confirmed]);
        VisaApplication::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('filters.range', 14)
                ->where('stats.travelers.current', 3)
                ->where('stats.bookings.current', 2)
                ->where('stats.visaApplications.current', 1)
                ->where('attention.pendingBookings', 1)
                ->where('attention.pendingVisaApplications', 1)
                ->where('attention.unreadMessages', 2)
                ->has('activity', 14)
                ->where('activity.13.bookings', 2)
                ->where('activity.13.visas', 1)
                ->where('bookingStatuses.0', ['key' => 'pending', 'label' => BookingStatus::Pending->label(), 'count' => 1])
                ->where('topPackages.0', ['title' => 'Bali Island Holiday', 'count' => 2])
                ->where('notifications.unreadContacts', 2)
                ->where('notifications.unread', 0)
            );
    }

    public function test_admin_can_change_the_dashboard_period(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard', ['range' => 30]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.range', 30)
                ->has('activity', 30)
            );

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard', ['range' => 999]))
            ->assertSessionHasErrors('range');
    }

    public function test_travelers_get_their_own_notifications_without_admin_counts(): void
    {
        ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('user.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.base', '/dashboard/notifications')
                ->where('notifications.unread', 0)
                ->missing('notifications.unreadContacts')
                ->missing('notifications.pendingBookings')
            );
    }

    public function test_admin_is_sent_to_the_admin_panel_from_the_user_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('user.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_seeded_development_accounts_can_log_in(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 2);

        $this->assertTrue(Auth::attempt(['email' => 'admin@fnftourism.test', 'password' => UserSeeder::PASSWORD]));
        $this->assertTrue(Auth::user()->isAdmin());

        Auth::logout();

        $this->assertTrue(Auth::attempt(['email' => 'user@fnftourism.test', 'password' => UserSeeder::PASSWORD]));
        $this->assertFalse(Auth::user()->isAdmin());
    }
}
