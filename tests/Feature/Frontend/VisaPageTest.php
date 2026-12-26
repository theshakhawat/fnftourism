<?php

namespace Tests\Feature\Frontend;

use App\Enums\VisaApplicationStatus;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visa;
use App\Models\VisaApplication;
use App\Notifications\VisaApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisaPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visa_list_shows_published_visas_in_order(): void
    {
        $second = Visa::factory()->create(['country' => 'Thailand', 'sort_order' => 2]);
        $first = Visa::factory()->create(['country' => 'Nepal', 'sort_order' => 1, 'price' => 3500]);
        Visa::factory()->unpublished()->create(['country' => 'Japan']);

        $this->get(route('visas.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Frontend/Visas')
                ->where('visas.total', 2)
                ->where('visas.data.0.id', $first->id)
                ->where('visas.data.0.title', 'Nepal Visa Application & Requirements for Bangladeshi')
                ->where('visas.data.0.price', 3500)
                ->where('visas.data.1.id', $second->id)
                ->where('types', ['Tourist Visa'])
            );
    }

    public function test_visas_can_be_searched_and_filtered_by_type(): void
    {
        Visa::factory()->create(['country' => 'Thailand']);
        $business = Visa::factory()->create(['country' => 'Malaysia', 'visa_type' => 'Business Visa']);

        $this->get(route('visas.index', ['search' => 'thai']))
            ->assertInertia(fn (Assert $page) => $page->where('visas.total', 1)->where('visas.data.0.country', 'Thailand'));

        $this->get(route('visas.index', ['type' => 'Business Visa']))
            ->assertInertia(fn (Assert $page) => $page->where('visas.total', 1)->where('visas.data.0.id', $business->id));
    }

    public function test_visa_page_shows_documents_price_and_contact_numbers(): void
    {
        Setting::put(Setting::VISA_CONTACTS, [['name' => 'Mr Rahim', 'phone' => '01700000000']]);
        $visa = Visa::factory()->create([
            'country' => 'Canada',
            'price' => 35000,
            'fees' => [
                ['label' => 'Embassy fee', 'amount' => 20000],
                ['label' => 'Service charge', 'amount' => 15000],
            ],
            'price_note' => 'Embassy fees can change without notice.',
            'notes' => "## Good to know\n\n<script>alert(1)</script>",
        ]);

        $this->get(route('visas.show', $visa))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Frontend/VisaDetails')
                ->where('visa.country', 'Canada')
                ->where('visa.price', 35000)
                ->where('visa.fees', [
                    ['label' => 'Embassy fee', 'amount' => 20000],
                    ['label' => 'Service charge', 'amount' => 15000],
                ])
                ->where('visa.price_note', 'Embassy fees can change without notice.')
                ->where('visa.requirements.0.title', 'Passport')
                ->where('visa.notes_html', fn (string $html) => str_contains($html, '<h2>Good to know</h2>') && ! str_contains($html, '<script>'))
                ->where('contacts', [['name' => 'Mr Rahim', 'phone' => '01700000000']])
                ->where('editUrl', null)
            );
    }

    public function test_visa_without_cost_lines_shows_its_price_as_one_line(): void
    {
        $visa = Visa::factory()->create(['price' => 9000, 'fees' => null]);

        $this->get(route('visas.show', $visa))
            ->assertInertia(fn (Assert $page) => $page
                ->where('visa.fees', [['label' => 'Visa fee & service charge', 'amount' => 9000]])
            );
    }

    public function test_contact_list_falls_back_to_the_office_phone(): void
    {
        $visa = Visa::factory()->create();

        $this->get(route('visas.show', $visa))
            ->assertInertia(fn (Assert $page) => $page->where('contacts.0.name', 'Visa Desk')->where('contacts.0.phone', Setting::contact()['phone']));
    }

    public function test_hidden_visas_are_only_visible_to_admins(): void
    {
        $visa = Visa::factory()->unpublished()->create();

        $this->get(route('visas.show', $visa))->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('visas.show', $visa))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('editUrl', route('admin.visas.edit', $visa, absolute: false)));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function application(array $overrides = []): array
    {
        $travelers = $overrides['travelers'] ?? 2;

        return [
            'name' => 'Karim Uddin',
            'email' => 'karim@example.com',
            'phone' => '01711111111',
            'password' => 'bangkok-trip-2027',
            'travelers' => $travelers,
            'companions' => array_map(fn (int $number): array => [
                'name' => "Companion {$number}",
                'email' => '',
                'phone' => '0181111111'.$number,
            ], range(2, max(2, $travelers))),
            'travel_date' => now()->addMonth()->toDateString(),
            'message' => 'We are a couple.',
            ...$overrides,
        ];
    }

    private function visaWithDocuments(): Visa
    {
        return Visa::factory()->create([
            'country' => 'Thailand',
            'requirements' => [
                ['title' => 'Passport', 'points' => ['Valid for 6 months.'], 'optional' => false],
                ['title' => 'Photographs', 'points' => [], 'optional' => false],
                ['title' => 'Travel documents', 'points' => ['Hotel booking.'], 'optional' => true],
            ],
        ]);
    }

    public function test_visa_page_marks_optional_documents(): void
    {
        $visa = $this->visaWithDocuments();

        $this->get(route('visas.show', $visa))
            ->assertInertia(fn (Assert $page) => $page
                ->where('visa.requirements.0.optional', false)
                ->where('visa.requirements.2.optional', true)
                ->where('uploadLimits.files', 3)
                ->where('uploadLimits.travelers', 10)
            );
    }

    public function test_traveler_can_apply_with_the_required_documents(): void
    {
        Notification::fake();
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $traveler = User::factory()->create();
        $visa = $this->visaWithDocuments();

        $this->actingAs($traveler)
            ->from(route('visas.show', $visa))
            ->post(route('visas.applications.store', $visa), $this->application([
                'companions' => [['name' => 'Rina Begum', 'email' => 'Rina@Example.com ', 'phone' => '01811111111']],
                'documents' => [
                    0 => [
                        0 => [UploadedFile::fake()->create('passport.pdf', 300, 'application/pdf')],
                        1 => [UploadedFile::fake()->image('photo-1.jpg'), UploadedFile::fake()->image('photo-2.jpg')],
                    ],
                    1 => [
                        0 => [UploadedFile::fake()->create('rina-passport.pdf', 300, 'application/pdf')],
                        1 => [UploadedFile::fake()->image('rina-photo.jpg')],
                    ],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user.visa-applications.show', VisaApplication::query()->sole()))
            ->assertInertiaFlash('success');

        $application = VisaApplication::query()->sole();
        $this->assertSame($visa->price, $application->unit_price);
        $this->assertSame($visa->price * 2, $application->total_amount, 'The visa price is paid for every traveler.');
        $this->assertSame('Thailand – Tourist Visa', $application->visa_name);
        $this->assertSame($traveler->id, $application->user_id);
        $this->assertSame(VisaApplicationStatus::Pending, $application->status);
        $this->assertSame(2, $application->travelers);
        [$karim, $rina] = $application->applicants->all();
        $this->assertSame([1, 'Karim Uddin', 'karim@example.com', '01711111111'], [$karim->position, $karim->name, $karim->email, $karim->phone]);
        $this->assertSame([2, 'Rina Begum', 'rina@example.com', '01811111111'], [$rina->position, $rina->name, $rina->email, $rina->phone]);
        $this->assertSame(['Passport', 'Photographs', 'Photographs'], $karim->documents->pluck('requirement')->all());
        $this->assertSame('passport.pdf', $karim->documents->first()->original_name);
        $this->assertSame(['rina-passport.pdf', 'rina-photo.jpg'], $rina->documents->pluck('original_name')->all());
        $this->assertCount(5, $application->documents);
        $application->documents->each(fn ($document) => Storage::disk('local')->assertExists($document->path));
        Notification::assertSentTo($admin, VisaApplicationReceived::class, function (VisaApplicationReceived $notification, array $channels) use ($admin, $application): bool {
            $mail = $notification->toMail($admin);
            $html = (string) $mail->render();

            return $channels === ['database', 'mail']
                && str_contains($mail->subject, $application->reference)
                && $mail->replyTo === [['karim@example.com', 'Karim Uddin']]
                && str_contains($html, '01711111111')
                && str_contains($html, 'Documents uploaded: 5');
        });
    }

    public function test_guest_applying_gets_an_account_and_is_signed_in(): void
    {
        Notification::fake();
        $visa = Visa::factory()->create(['requirements' => [], 'price' => 5000]);

        $this->post(route('visas.applications.store', $visa), $this->application(['travelers' => 3]))
            ->assertSessionHasNoErrors();

        $traveler = User::query()->where('email', 'karim@example.com')->sole();
        $application = VisaApplication::query()->sole();

        $this->assertAuthenticatedAs($traveler);
        $this->assertSame($traveler->id, $application->user_id);
        $this->assertSame(15000, $application->total_amount);
        $this->assertTrue(Hash::check('bangkok-trip-2027', $traveler->password));
    }

    public function test_guest_applying_must_choose_a_password(): void
    {
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), $this->application(['password' => '']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_guest_whose_email_has_an_account_must_log_in_to_apply(): void
    {
        User::factory()->create(['email' => 'karim@example.com']);
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), $this->application())
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_admins_cannot_apply(): void
    {
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('visas.applications.store', $visa), $this->application())
            ->assertSessionHasErrors('account');

        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_required_documents_must_be_uploaded(): void
    {
        Storage::fake('local');
        $visa = $this->visaWithDocuments();

        $this->post(route('visas.applications.store', $visa), $this->application([
            'travelers' => 1,
            'companions' => [],
            'documents' => [[
                1 => [UploadedFile::fake()->create('photo.exe', 10, 'application/octet-stream')],
                2 => array_fill(0, 4, UploadedFile::fake()->image('hotel.jpg')),
            ]],
        ]))->assertSessionHasErrors([
            'documents.0.0' => 'Upload your Passport document.',
            'documents.0.1.0',
            'documents.0.2',
        ]);

        $this->assertDatabaseCount('visa_applications', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_every_traveler_must_upload_their_own_documents(): void
    {
        Storage::fake('local');
        $visa = Visa::factory()->create(['requirements' => [['title' => 'Passport', 'points' => []]]]);

        $this->post(route('visas.applications.store', $visa), $this->application([
            'travelers' => 3,
            'documents' => [
                0 => [0 => [UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf')]],
                2 => [0 => [UploadedFile::fake()->create('passport-3.pdf', 100, 'application/pdf')]],
            ],
        ]))->assertSessionHasErrors(['documents.1.0' => "Upload traveler 2's Passport document."])
            ->assertSessionDoesntHaveErrors(['documents.0.0', 'documents.2.0']);

        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_every_traveler_needs_their_own_details(): void
    {
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), $this->application([
            'travelers' => 3,
            'companions' => [['name' => 'Rina Begum', 'email' => '', 'phone' => '01811111111']],
        ]))->assertSessionHasErrors(['companions' => 'Fill in the details of every traveler.']);

        $this->post(route('visas.applications.store', $visa), $this->application([
            'travelers' => 2,
            'companions' => [['name' => '', 'email' => 'not-an-email', 'phone' => '']],
        ]))->assertSessionHasErrors(['companions.0.name', 'companions.0.email', 'companions.0.phone']);

        $this->post(route('visas.applications.store', $visa), $this->application([
            'travelers' => 11,
        ]))->assertSessionHasErrors(['travelers']);

        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_planned_travel_date_is_required(): void
    {
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), $this->application(['travel_date' => '']))
            ->assertSessionHasErrors(['travel_date' => 'Choose the date you plan to travel.']);

        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_files_larger_than_the_limit_are_refused(): void
    {
        Storage::fake('local');
        $visa = Visa::factory()->create(['requirements' => [['title' => 'Passport', 'points' => []]]]);

        $this->post(route('visas.applications.store', $visa), $this->application([
            'documents' => [[[UploadedFile::fake()->create('passport.pdf', 6000, 'application/pdf')]]],
        ]))->assertSessionHasErrors(['documents.0.0.0']);

        $this->assertDatabaseCount('visa_applications', 0);
    }

    public function test_visa_without_documents_can_be_applied_for_without_uploads(): void
    {
        Notification::fake();
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), $this->application())
            ->assertSessionHasNoErrors();

        $application = VisaApplication::query()->sole();
        $this->assertSame(0, $application->documents()->count());
        $this->assertSame(['Karim Uddin', 'Companion 2'], $application->applicants->pluck('name')->all());
    }

    public function test_visa_application_is_validated(): void
    {
        $visa = Visa::factory()->create(['requirements' => []]);

        $this->post(route('visas.applications.store', $visa), [
            'name' => '',
            'email' => 'not-an-email',
            'phone' => 'abc',
            'travelers' => 0,
            'travel_date' => now()->subDay()->toDateString(),
            'website' => 'spam',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'travelers', 'travel_date', 'website']);

        $this->post(route('visas.applications.store', Visa::factory()->unpublished()->create()), [
            'name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '01711111111', 'travelers' => 1,
        ])->assertNotFound();

        $this->assertDatabaseCount('visa_applications', 0);
    }
}
