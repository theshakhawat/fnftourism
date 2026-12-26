<?php

namespace Tests\Feature\Frontend;

use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\User;
use App\Models\Visa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_title_description_canonical_and_sharing_tags_in_the_html(): void
    {
        $package = TourPackage::factory()->create(['title' => 'Bali Island Holiday', 'overview' => 'Beaches, temples and rice terraces on the Island of the Gods.', 'price' => 85000]);

        $html = $this->get(route('packages.show', [$package, 'utm_source' => 'facebook']))->assertOk()->getContent();

        $this->assertStringContainsString('<title data-inertia="">Bali Island Holiday - FNF Tourism</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Beaches, temples and rice terraces on the Island of the Gods." data-inertia="description">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('packages.show', $package).'" data-inertia="canonical">', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow, max-image-preview:large"', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Bali Island Holiday - FNF Tourism"', $html);
        $this->assertStringContainsString('"@type":"TouristTrip"', $html);
        $this->assertStringContainsString('"price":85000,"priceCurrency":"BDT"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringContainsString('"@type":"TravelAgency"', $html);
    }

    public function test_tags_are_shared_for_in_site_navigation(): void
    {
        $destination = Destination::factory()->create(['name' => 'Nepal']);

        $this->get(route('destinations.show', $destination))
            ->assertInertia(fn (Assert $page) => $page
                ->where('head.0', '<title data-inertia="">Nepal Tour Packages</title>')
                ->where('head', fn ($head) => collect($head)->contains(fn (string $tag) => str_contains($tag, '"@type":"TouristDestination"')))
            );
    }

    public function test_blog_posts_and_visas_describe_themselves(): void
    {
        $post = BlogPost::factory()->create(['title' => 'Best Time to Visit Sajek', 'excerpt' => 'When the clouds roll in.']);
        $visa = Visa::factory()->create(['title' => 'Thailand Tourist Visa for Bangladeshi', 'price' => 6500]);

        $postHtml = $this->get(route('blog.show', $post))->getContent();
        $this->assertStringContainsString('"@type":"BlogPosting"', $postHtml);
        $this->assertStringContainsString('<meta property="og:type" content="article"', $postHtml);

        $visaHtml = $this->get(route('visas.show', $visa))->getContent();
        $this->assertStringContainsString('"@type":"Service"', $visaHtml);
        $this->assertStringContainsString('"price":6500', $visaHtml);
    }

    public function test_private_pages_and_search_results_are_not_indexed(): void
    {
        $this->get(route('search'))->assertSee('<meta name="robots" content="noindex, follow"', false);
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex, nofollow"', false)->assertDontSee('application/ld+json', false);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertSee('noindex, nofollow', false);
    }

    public function test_paginated_lists_keep_the_page_number_in_the_canonical_url(): void
    {
        $this->get(route('packages.index', ['page' => 2, 'sort' => 'price']))
            ->assertSee('<link rel="canonical" href="'.route('packages.index').'?page=2"', false);
    }

    public function test_text_in_structured_data_cannot_close_the_script_tag(): void
    {
        $package = TourPackage::factory()->create(['overview' => 'Fun </script><script>alert(1)</script>']);

        $this->get(route('packages.show', $package))->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_sitemap_lists_every_public_page(): void
    {
        $package = TourPackage::factory()->create();
        $destination = Destination::factory()->create();
        $visa = Visa::factory()->create();
        $hidden = Visa::factory()->unpublished()->create();
        $post = BlogPost::factory()->create();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        foreach ([route('home'), route('packages.show', $package), route('destinations.show', $destination), route('visas.show', $visa), route('blog.show', $post), route('services.index')] as $url) {
            $response->assertSee('<loc>'.$url.'</loc>', false);
        }

        $response->assertDontSee(route('visas.show', $hidden), false);
    }

    public function test_robots_points_to_the_sitemap_and_keeps_panels_out(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}
