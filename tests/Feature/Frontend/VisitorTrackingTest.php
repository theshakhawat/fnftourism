<?php

namespace Tests\Feature\Frontend;

use App\Models\PageView;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * What the fake location service answers.
     *
     * @var array<string, mixed>
     */
    private array $geoAnswer = ['success' => false, 'message' => 'Not expected in this test'];

    private const string CHROME_ON_ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Mobile Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        Http::fake(['ipwho.is/*' => fn () => Http::response($this->geoAnswer)]);
    }

    private function assertNoLookup(): void
    {
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'ipwho.is'));
    }

    public function test_a_page_visit_is_counted_with_device_source_and_location(): void
    {
        $this->geoAnswer = [
            'success' => true,
            'country' => 'Bangladesh',
            'country_code' => 'BD',
            'region' => 'Dhaka Division',
            'city' => 'Dhaka',
            'connection' => ['isp' => 'Grameenphone Ltd.'],
        ];

        $response = $this->withServerVariables(['REMOTE_ADDR' => '103.4.145.2'])
            ->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID, 'Referer' => 'https://www.google.com/'])
            ->get('/about?utm=x')
            ->assertOk()
            ->assertCookie('fnf_visitor');

        $visitor = Visitor::query()->sole();
        $this->assertSame($response->getCookie('fnf_visitor', decrypt: true)->getValue(), $visitor->visitor_key);
        $this->assertSame(['mobile', 'Android', 'Chrome'], [$visitor->device, $visitor->os, $visitor->browser]);
        $this->assertSame('https://www.google.com/', $visitor->referrer);
        $this->assertSame('/about?utm=x', $visitor->landing_page);
        $this->assertSame(['BD', 'Bangladesh', 'Dhaka', 'Grameenphone Ltd.'], [$visitor->country_code, $visitor->country, $visitor->city, $visitor->isp]);
        $this->assertNotNull($visitor->located_at);
        $this->assertSame(1, PageView::query()->count());
        Http::assertSent(fn ($request) => $request->url() === 'https://ipwho.is/103.4.145.2');
    }

    /**
     * @return array<string, array{string, string|null, string|null, string}>
     */
    public static function proxiedRequests(): array
    {
        return [
            'Cloudflare, then the local proxy' => ['127.0.0.1', '103.4.145.2, 172.68.10.5', '103.4.145.2', '103.4.145.2'],
            'local proxy only passes Cloudflare\'s address' => ['127.0.0.1', '172.68.10.5', '103.4.145.2', '103.4.145.2'],
            'local proxy passes no address' => ['127.0.0.1', null, '103.4.145.2', '103.4.145.2'],
            'visitor\'s address was already restored' => ['127.0.0.1', '103.4.145.2', '103.4.145.2', '103.4.145.2'],
            'Cloudflare straight to the app' => ['172.68.10.5', '103.4.145.2', '103.4.145.2', '103.4.145.2'],
            'visitor on IPv6' => ['127.0.0.1', '2606:4700::1', '2400:c600:1::5', '2400:c600:1::5'],
            'made-up address in front of the real one' => ['127.0.0.1', '8.8.8.8, 103.4.145.2, 172.68.10.5', '103.4.145.2', '103.4.145.2'],
            'made-up header sent around Cloudflare' => ['127.0.0.1', '8.8.8.8, 45.10.20.30', '8.8.8.8', '45.10.20.30'],
            'made-up headers without any proxy' => ['45.10.20.30', '8.8.8.8', '8.8.8.8', '45.10.20.30'],
            'no proxy headers' => ['45.10.20.30', null, null, '45.10.20.30'],
        ];
    }

    #[DataProvider('proxiedRequests')]
    public function test_the_visitors_own_address_is_saved_behind_proxies(string $remote, ?string $forwarded, ?string $cloudflare, string $expected): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => $remote])
            ->withHeaders(array_filter([
                'User-Agent' => self::CHROME_ON_ANDROID,
                'X-Forwarded-For' => $forwarded,
                'CF-Connecting-IP' => $cloudflare,
            ]))
            ->get('/about')
            ->assertOk();

        $this->assertSame($expected, Visitor::query()->sole()->ip);
    }

    public function test_a_forwarded_host_name_is_not_trusted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Host' => 'evil.test'])
            ->get('/about')
            ->assertDontSee('evil.test');
    }

    public function test_a_returning_visitor_is_recognised_and_not_looked_up_again(): void
    {
        $visitor = Visitor::factory()->create(['ip' => '127.0.0.1', 'page_views' => 3, 'last_page' => '/']);

        $this->withCookie('fnf_visitor', $visitor->visitor_key)
            ->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])
            ->get('/contact')
            ->assertOk();

        $this->assertSame(1, Visitor::query()->count());
        $visitor->refresh();
        $this->assertSame(4, $visitor->page_views);
        $this->assertSame('/contact', $visitor->last_page);
        $this->assertSame(['/contact'], PageView::query()->pluck('path')->all());
        $this->assertNoLookup();
    }

    public function test_a_local_address_is_not_looked_up(): void
    {
        $this->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/')->assertOk();

        $this->assertSame('Local network', Visitor::query()->sole()->country);
        $this->assertNoLookup();
    }

    public function test_a_failed_lookup_leaves_the_visitor_unlocated(): void
    {

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])
            ->get('/')
            ->assertOk();

        $visitor = Visitor::query()->sole();
        $this->assertNull($visitor->located_at);
        $this->assertNull($visitor->country);
    }

    public function test_bots_admins_panels_and_background_requests_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID, 'Purpose' => 'prefetch'])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/does-not-exist')->assertNotFound();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/')->assertOk();
        $this->actingAs($admin)->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/admin')->assertOk();

        $this->assertSame(0, Visitor::query()->count());
    }

    public function test_signed_in_travelers_are_linked_to_their_visits(): void
    {
        $traveler = User::factory()->create();

        $this->actingAs($traveler)->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/')->assertOk();
        $this->actingAs($traveler)->withHeaders(['User-Agent' => self::CHROME_ON_ANDROID])->get('/dashboard')->assertOk();

        $visitor = Visitor::query()->sole();
        $this->assertSame($traveler->id, $visitor->user_id);
        $this->assertSame(1, $visitor->page_views, 'The traveler panel is not counted.');
    }

    public function test_user_agents_are_described(): void
    {
        $this->assertSame(
            ['device' => 'desktop', 'os' => 'Windows', 'browser' => 'Edge'],
            Visitor::describeUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36 Edg/126.0'),
        );
        $this->assertSame(
            ['device' => 'tablet', 'os' => 'iOS', 'browser' => 'Safari'],
            Visitor::describeUserAgent('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'),
        );
        $this->assertTrue(Visitor::isBot('curl/8.0'));
        $this->assertFalse(Visitor::isBot(self::CHROME_ON_ANDROID));
    }

    public function test_old_visitors_are_pruned(): void
    {
        $old = Visitor::factory()->create(['last_seen_at' => now()->subMonths(14)]);
        $recent = Visitor::factory()->create(['last_seen_at' => now()->subMonths(2)]);
        PageView::factory()->for($old)->create();

        $this->artisan('model:prune', ['--model' => [Visitor::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertSame(0, PageView::query()->count());
    }
}
