<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);

        Route::middleware('web')->get('/_test/abort/{code}', fn (int $code) => abort($code));
        Route::middleware('web')->get('/_test/crash', fn () => throw new RuntimeException('Secret database password is hunter2'));
        Route::middleware('web')->get('/_test/throttled', fn () => throw new ThrottleRequestsException(headers: ['Retry-After' => 42]));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function pages(): array
    {
        return [
            'forbidden' => [403, 'Access denied'],
            'not found' => [404, 'Page not found'],
            'too many requests' => [429, 'Too many requests - please wait a moment'],
            'server error' => [500, 'Something went wrong on our side'],
            'maintenance' => [503, 'We&#039;ll be back soon'],
        ];
    }

    #[DataProvider('pages')]
    public function test_each_error_page_is_branded(int $code, string $heading): void
    {
        $this->get("/_test/abort/{$code}")
            ->assertStatus($code)
            ->assertSee($heading, false)
            ->assertSee(config('site.name'))
            ->assertSee(url('/'), false)
            ->assertSee('noindex', false);
    }

    public function test_missing_pages_offer_links_to_the_main_sections(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Back to Home')
            ->assertSee(url('/packages'), false)
            ->assertSee(url('/destinations'), false)
            ->assertSee(url('/contact'), false);
    }

    public function test_server_errors_do_not_show_details_in_production(): void
    {
        $this->get('/_test/crash')
            ->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertDontSee('hunter2')
            ->assertDontSee('RuntimeException');
    }

    public function test_the_rate_limit_page_says_how_long_to_wait(): void
    {
        $this->get('/_test/throttled')
            ->assertStatus(429)
            ->assertSee('42 seconds');
    }

    public function test_inertia_page_visits_load_the_error_page_in_full(): void
    {
        $this->get('/this-page-does-not-exist', ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/this-page-does-not-exist'));
    }

    public function test_inertia_shows_the_details_while_debugging(): void
    {
        config(['app.debug' => true]);

        $this->get('/this-page-does-not-exist', ['X-Inertia' => 'true'])->assertNotFound();
    }

    public function test_json_requests_still_get_json_errors(): void
    {
        $this->getJson('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
