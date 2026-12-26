<?php

namespace Tests\Feature\Frontend;

use App\Enums\BookingStatus;
use App\Enums\ContactSubject;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use App\Notifications\BookingPlaced;
use App\Notifications\BookingRequested;
use App\Notifications\ContactMessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PackageDetailsPageTest extends TestCase
{
    use RefreshDatabase;

    private TourPackage $tourPackage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tourPackage = TourPackage::factory()
            ->for(Destination::factory()->create(['name' => 'Sylhet']))
            ->create([
                'title' => 'Srimangal and Sylhet Tour',
                'price' => 14500,
                'child_price' => 10000,
                'max_children' => 2,
                'max_infants' => 1,
                'duration_days' => 4,
                'duration_nights' => 3,
                'overview' => 'Tea gardens and waterfalls.',
                'highlights' => ['Enjoy Srimangal tour'],
                'itinerary' => [['title' => 'Arrival', 'description' => 'Hotel check-in.']],
                'included' => ['Daily breakfast'],
                'excluded' => ['Entry fees'],
                'group_size' => 'Unlimited',
                'languages' => 'Bengali, English',
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingPayload(array $overrides = []): array
    {
        return [
            'travel_date' => now()->addMonth()->toDateString(),
            'adults' => 2,
            'children' => 1,
            'infants' => 1,
            'name' => ' Tanvir Ahmed ',
            'email' => 'Tanvir@Example.com',
            'phone' => '01911000111',
            'password' => 'sylhet-trip-2027',
            'note' => 'Hill-view room please.',
            ...$overrides,
        ];
    }

    public function test_package_page_shows_all_details(): void
    {
        $sameDestination = TourPackage::factory()->create(['destination_id' => $this->tourPackage->destination_id, 'sort_order' => 9]);
        TourPackage::factory()->create(['sort_order' => 1]);

        $this->get(route('packages.show', $this->tourPackage))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Frontend/PackageDetails')
                ->where('tourPackage.title', 'Srimangal and Sylhet Tour')
                ->where('tourPackage.duration', '4 Days 3 Nights')
                ->where('tourPackage.destination', ['name' => 'Sylhet', 'slug' => 'sylhet'])
                ->where('tourPackage.itinerary.0.title', 'Arrival')
                ->where('tourPackage.included', ['Daily breakfast'])
                ->where('tourPackage.excluded', ['Entry fees'])
                ->where('tourPackage.group_size', 'Unlimited')
                ->where('tourPackage.price', 14500)
                ->where('tourPackage.child_price', 10000)
                ->where('tourPackage.max_children', 2)
                ->where('tourPackage.max_infants', 1)
                ->has('related', 2)
                ->where('related.0.id', $sameDestination->id)
            );
    }

    public function test_booking_forms_start_empty_for_signed_in_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('packages.show', $this->tourPackage))
            ->assertInertia(fn (Assert $page) => $page->missing('traveler'));
    }

    public function test_search_link_prefills_the_travel_date_and_adults(): void
    {
        $package = TourPackage::factory()->create();
        $date = now()->addMonth()->toDateString();

        $this->get(route('packages.show', [$package, 'travel_date' => $date, 'adults' => 3]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('trip', ['travel_date' => $date, 'adults' => 3]));
    }

    public function test_unbookable_search_values_are_ignored(): void
    {
        $package = TourPackage::factory()->create();

        foreach ([
            ['travel_date' => now()->subDay()->toDateString(), 'adults' => 0],
            ['travel_date' => now()->addYears(3)->toDateString(), 'adults' => 999],
            ['travel_date' => 'tomorrow', 'adults' => 'two'],
            [],
        ] as $query) {
            $this->get(route('packages.show', [$package, ...$query]))
                ->assertInertia(fn (Assert $page) => $page->where('trip', ['travel_date' => '', 'adults' => 1]));
        }
    }

    public function test_unknown_package_is_not_found(): void
    {
        $this->get('/packages/no-such-tour')->assertNotFound();
    }

    public function test_guest_booking_creates_an_account_signs_in_and_notifies_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload([
            'unit_price' => 1,
            'estimated_total' => 1,
        ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.bookings.show', Booking::sole()))
            ->assertInertiaFlash('success');

        $booking = Booking::sole();
        $traveler = User::query()->where('email', 'tanvir@example.com')->sole();

        $this->assertAuthenticatedAs($traveler);
        $this->assertFalse($traveler->isAdmin());
        $this->assertSame('Tanvir Ahmed', $traveler->name);
        $this->assertSame($traveler->id, $booking->user_id);
        $this->assertMatchesRegularExpression('/^FNF-[A-Z0-9]{6}$/', $booking->reference);
        $this->assertSame('Srimangal and Sylhet Tour', $booking->package_title);
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(14500, $booking->unit_price);
        $this->assertSame(10000, $booking->child_unit_price);
        $this->assertSame(14500 * 2 + 10000, $booking->estimated_total, 'Adults and children pay their own price, infants travel free.');

        Notification::assertSentTo($admin, BookingRequested::class, function (BookingRequested $notification, array $channels) use ($admin, $booking): bool {
            $mail = $notification->toMail($admin);

            return $channels === ['database', 'mail']
                && str_contains($mail->subject, $booking->reference)
                && $mail->replyTo === [['tanvir@example.com', 'Tanvir Ahmed']]
                && str_contains((string) $mail->render(), '01911000111');
        });
        Notification::assertSentTo($traveler, BookingPlaced::class, function (BookingPlaced $notification, array $channels) use ($traveler): bool {
            return $channels === ['database', 'mail']
                && str_contains((string) $notification->toMail($traveler)->render(), 'not confirmed yet');
        });
    }

    public function test_a_second_open_request_for_the_same_tour_is_refused(): void
    {
        $traveler = User::factory()->create();
        $first = Booking::factory()->for($this->tourPackage)->create(['user_id' => $traveler->id, 'status' => BookingStatus::Contacted]);
        Booking::factory()->for($this->tourPackage)->create();

        $this->actingAs($traveler)
            ->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload())
            ->assertSessionHasErrors('account');
        $this->assertSame(1, $traveler->bookings()->count());

        $this->post(route('packages.bookings.store', TourPackage::factory()->create(['max_children' => 2, 'max_infants' => 1])), $this->bookingPayload())
            ->assertSessionHasNoErrors();

        $first->update(['status' => BookingStatus::Cancelled]);
        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload())
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $traveler->bookings()->count());
    }

    public function test_guest_can_log_in_later_with_the_password_chosen_while_booking(): void
    {
        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload());
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => 'tanvir@example.com', 'password' => 'sylhet-trip-2027'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs(User::query()->where('email', 'tanvir@example.com')->sole());
    }

    public function test_guest_must_choose_a_valid_password(): void
    {
        foreach (['', 'short'] as $password) {
            $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload(['password' => $password]))
                ->assertSessionHasErrors('password');
        }

        $this->assertGuest();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guest_whose_email_has_an_account_must_log_in(): void
    {
        User::factory()->create(['email' => 'tanvir@example.com']);

        $this->from(route('packages.show', $this->tourPackage))
            ->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload())
            ->assertSessionHasErrors(['email' => 'This email already has an account. Please log in to continue.']);

        $this->assertGuest();
        $this->assertDatabaseCount('bookings', 0);
        $this->assertSame(route('packages.show', $this->tourPackage), session('url.intended'));
    }

    public function test_admins_cannot_book(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload())
            ->assertSessionHasErrors('account');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_is_linked_to_the_signed_in_traveler(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload(['password' => null]))
            ->assertSessionHasNoErrors();

        $this->assertSame($user->id, Booking::sole()->user_id);
    }

    public function test_booking_notification_links_to_the_admin_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload());

        $booking = Booking::sole();
        $data = $admin->notifications()->sole()->data;

        $this->assertSame('booking', $data['kind']);
        $this->assertSame($booking->id, $data['booking_id']);
        $this->assertSame('New booking request from Tanvir Ahmed', $data['title']);
        $this->assertSame(route('admin.bookings.show', $booking, absolute: false), $data['url']);
    }

    public function test_children_and_infants_cannot_exceed_the_package_limits(): void
    {
        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload([
            'children' => 3,
            'infants' => 2,
        ]))->assertSessionHasErrors([
            'children' => 'This tour takes up to 2 children per booking.',
            'infants' => 'This tour takes up to 1 infant per booking.',
        ]);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_adults_only_package_rejects_children(): void
    {
        $this->tourPackage->update(['max_children' => 0, 'max_infants' => 0]);

        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload())
            ->assertSessionHasErrors([
                'children' => 'This tour is for adults only.',
                'infants' => 'Infants cannot join this tour.',
            ]);

        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload(['children' => 0, 'infants' => 0]))
            ->assertSessionHasNoErrors();
    }

    public function test_booking_details_are_validated(): void
    {
        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload([
            'travel_date' => now()->subDay()->toDateString(),
            'adults' => 0,
            'phone' => '',
            'email' => 'nope',
        ]))->assertSessionHasErrors(['travel_date', 'adults', 'phone', 'email']);

        $this->post(route('packages.bookings.store', $this->tourPackage), $this->bookingPayload(['website' => 'spam']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_question_about_a_package_is_saved_under_contacts(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->post(route('packages.inquiries.store', $this->tourPackage), [
            'name' => 'Nusrat Jahan',
            'email' => 'nusrat@example.com',
            'message' => 'Is this tour available for a group of 20?',
        ])->assertSessionHasNoErrors();

        $message = ContactMessage::sole();

        $this->assertSame(ContactSubject::TourPackage, $message->subject);
        $this->assertStringContainsString('Srimangal and Sylhet Tour', $message->message);
        $this->assertStringContainsString('group of 20', $message->message);
        Notification::assertSentTo($admin, ContactMessageReceived::class);
    }
}
