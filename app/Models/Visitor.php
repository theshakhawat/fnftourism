<?php

namespace App\Models;

use Database\Factories\VisitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * A browser that opened the public website, recognised by a first-party cookie.
 * Its location and internet provider come from its IP address (see config/visitors.php).
 */
#[Fillable([
    'visitor_key', 'user_id', 'ip', 'country_code', 'country', 'region', 'city', 'isp',
    'device', 'os', 'browser', 'user_agent', 'referrer', 'landing_page', 'last_page',
    'page_views', 'located_at', 'first_seen_at', 'last_seen_at',
])]
class Visitor extends Model
{
    /** @use HasFactory<VisitorFactory> */
    use HasFactory;

    use MassPrunable;

    public const string DEVICE_DESKTOP = 'desktop';

    public const string DEVICE_MOBILE = 'mobile';

    public const string DEVICE_TABLET = 'tablet';

    /**
     * Crawlers and tools that are not people; their requests are not counted.
     */
    private const string BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|axios|go-http|java\\//i';

    /**
     * @return HasMany<PageView, $this>
     */
    public function pageViews(): HasMany
    {
        return $this->hasMany(PageView::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Visitors seen within the last few minutes.
     */
    #[Scope]
    protected function online(Builder $query, int $minutes = 5): void
    {
        $query->where('last_seen_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Visitors not seen for longer than the retention period are removed by model:prune.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('last_seen_at', '<', now()->subMonths((int) config('visitors.keep_months')));
    }

    /**
     * Whether a user agent belongs to a crawler or tool rather than a person.
     */
    public static function isBot(?string $userAgent): bool
    {
        return blank($userAgent) || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    /**
     * Device type, operating system and browser read from a user agent.
     *
     * @return array{device: string, os: string|null, browser: string|null}
     */
    public static function describeUserAgent(?string $userAgent): array
    {
        $ua = (string) $userAgent;

        $device = match (true) {
            (bool) preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $ua) => self::DEVICE_TABLET,
            (bool) preg_match('/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone|Opera Mini/i', $ua) => self::DEVICE_MOBILE,
            default => self::DEVICE_DESKTOP,
        };

        $os = match (true) {
            (bool) preg_match('/Windows Phone/i', $ua) => 'Windows Phone',
            (bool) preg_match('/Windows/i', $ua) => 'Windows',
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'iOS',
            (bool) preg_match('/Mac OS X|Macintosh/i', $ua) => 'macOS',
            (bool) preg_match('/Android/i', $ua) => 'Android',
            (bool) preg_match('/CrOS/i', $ua) => 'ChromeOS',
            (bool) preg_match('/Linux/i', $ua) => 'Linux',
            default => null,
        };

        $browser = match (true) {
            (bool) preg_match('/Edg(e|A|iOS)?\\//i', $ua) => 'Edge',
            (bool) preg_match('/OPR\\/|Opera/i', $ua) => 'Opera',
            (bool) preg_match('/SamsungBrowser/i', $ua) => 'Samsung Internet',
            (bool) preg_match('/UCBrowser/i', $ua) => 'UC Browser',
            (bool) preg_match('/FBAN|FBAV/i', $ua) => 'Facebook app',
            (bool) preg_match('/Firefox|FxiOS/i', $ua) => 'Firefox',
            (bool) preg_match('/Chrome|CriOS/i', $ua) => 'Chrome',
            (bool) preg_match('/Safari/i', $ua) => 'Safari',
            default => null,
        };

        return ['device' => $device, 'os' => $os, 'browser' => $browser];
    }

    /**
     * Whether an IP belongs to a local or private network, which has no location.
     */
    public static function isPrivateIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Fill in country, region, city and internet provider from the IP address.
     * Failures are logged and leave the visitor without a location.
     */
    public function locate(): void
    {
        if (! config('visitors.geo.enabled') || $this->located_at !== null) {
            return;
        }

        if (self::isPrivateIp($this->ip)) {
            $this->forceFill(['country' => 'Local network', 'located_at' => now()])->save();

            return;
        }

        try {
            $location = Cache::remember(
                'visitor-location:'.$this->ip,
                now()->addDays((int) config('visitors.geo.cache_days')),
                fn (): array => self::lookUp($this->ip),
            );
        } catch (Throwable $exception) {
            Log::warning('Visitor location lookup failed.', ['ip' => $this->ip, 'error' => $exception->getMessage()]);

            return;
        }

        $this->forceFill([...$location, 'located_at' => now()])->save();
    }

    /**
     * Ask the geolocation service about an IP (ipwho.is JSON shape).
     *
     * @return array{country_code: string|null, country: string|null, region: string|null, city: string|null, isp: string|null}
     */
    private static function lookUp(string $ip): array
    {
        $response = Http::timeout((int) config('visitors.geo.timeout'))
            ->acceptJson()
            ->get(str_replace('{ip}', urlencode($ip), (string) config('visitors.geo.url')))
            ->throw();

        if ($response->json('success') === false) {
            throw new \RuntimeException((string) ($response->json('message') ?? 'Lookup refused'));
        }

        $text = fn (?string $value, int $max): ?string => filled($value) ? Str::limit(trim($value), $max, '') : null;
        $code = strtoupper((string) $response->json('country_code'));

        return [
            'country_code' => preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : null,
            'country' => $text($response->json('country'), 80),
            'region' => $text($response->json('region'), 80),
            'city' => $text($response->json('city'), 80),
            'isp' => $text($response->json('connection.isp') ?? $response->json('connection.org') ?? $response->json('isp'), 150),
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_views' => 'integer',
            'located_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
