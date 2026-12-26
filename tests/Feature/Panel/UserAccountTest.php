<?php

namespace Tests\Feature\Panel;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingCancelledByTraveler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $traveler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->traveler = User::factory()->create(['password' => 'old-password-1']);
    }

    public function test_traveler_can_update_their_profile_but_not_their_role(): void
    {
        $this->actingAs($this->traveler)
            ->get(route('user.profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->component('User/Profile')->where('profile.email', $this->traveler->email));

        $this->patch(route('user.profile.update'), [
            'name' => 'Nusrat Jahan',
            'email' => 'nusrat@example.com',
            'phone' => '01811111111',
            'role' => 'admin',
        ])->assertRedirect(route('user.profile.edit'));

        $this->traveler->refresh();
        $this->assertSame(['Nusrat Jahan', 'nusrat@example.com', '01811111111'], [$this->traveler->name, $this->traveler->email, $this->traveler->phone]);
        $this->assertFalse($this->traveler->isAdmin());
    }

    public function test_traveler_can_upload_and_remove_a_photo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->traveler)
            ->post(route('user.profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg', 200, 200)])
            ->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($this->traveler->refresh()->avatar);

        $this->delete(route('user.profile.avatar.destroy'));
        $this->assertNull($this->traveler->refresh()->avatar);
    }

    public function test_traveler_can_change_their_password_with_the_current_one(): void
    {
        $new = ['password' => 'new-password-2', 'password_confirmation' => 'new-password-2'];

        $this->actingAs($this->traveler)
            ->get(route('user.password.edit'))
            ->assertInertia(fn (Assert $page) => $page->component('User/ChangePassword'));

        $this->put(route('user.password.update'), ['current_password' => 'wrong', ...$new])
            ->assertSessionHasErrors('current_password');
        $this->put(route('user.password.update'), ['current_password' => 'old-password-1', ...$new])
            ->assertRedirect(route('user.password.edit'));

        $this->assertTrue(Hash::check('new-password-2', $this->traveler->refresh()->password));
    }

    public function test_traveler_can_cancel_an_open_request_and_admins_are_told(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create(['user_id' => $this->traveler->id]);

        $this->actingAs($this->traveler)
            ->get(route('user.bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page->where('booking.can_cancel', true));

        $this->post(route('user.bookings.cancel', $booking))->assertInertiaFlash('success');

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame(BookingCancelledByTraveler::class, $admin->notifications()->sole()->type);
        $this->assertSame(0, $this->traveler->notifications()->count());
    }

    public function test_confirmed_bookings_and_other_travelers_bookings_cannot_be_cancelled(): void
    {
        $confirmed = Booking::factory()->confirmed()->create(['user_id' => $this->traveler->id]);
        $others = Booking::factory()->create(['user_id' => User::factory()]);

        $this->actingAs($this->traveler)->post(route('user.bookings.cancel', $confirmed))->assertInertiaFlash('error');
        $this->actingAs($this->traveler)->post(route('user.bookings.cancel', $others))->assertNotFound();

        $this->assertSame(BookingStatus::Confirmed, $confirmed->refresh()->status);
        $this->assertSame(BookingStatus::Pending, $others->refresh()->status);
    }
}
