<?php

namespace Tests\Feature\Frontend;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_page_lists_published_services_in_order(): void
    {
        Service::factory()->create(['title' => 'Hotel Booking', 'sort_order' => 2]);
        Service::factory()->create(['title' => 'Tour Packages', 'sort_order' => 1]);
        Service::factory()->create(['title' => 'Hidden Service', 'is_published' => false]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Frontend/Services')
                ->has('services', 2)
                ->where('services.0.title', 'Tour Packages')
                ->where('services.1.title', 'Hotel Booking')
                ->has('highlights', count(config('home.highlights.items')))
            );
    }

    public function test_highlights_follow_the_home_page_switch(): void
    {
        Setting::put(Setting::HOME, ['highlights' => ['is_visible' => false]]);

        $this->get(route('services.index'))
            ->assertInertia(fn (Assert $page) => $page->has('highlights', 0));
    }

    public function test_services_page_renders_without_services(): void
    {
        $this->get(route('services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services', 0));
    }
}
