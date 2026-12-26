<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Visitor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts the pages people open on the public website for Admin → Visitors.
 * Admins, the panels, bots, prefetches and partial reloads are left out.
 */
class TrackVisitor
{
    /**
     * Paths that are never counted.
     *
     * @var array<int, string>
     */
    private const array IGNORED_PATHS = [
        'admin', 'admin/*', 'dashboard', 'dashboard/*', 'payments/*', 'storage/*', 'build/*', 'up', 'logout',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCount($request, $response)) {
            return $response;
        }

        try {
            $visitor = $this->record($request);
        } catch (Throwable $exception) {
            // Statistics must never break a page.
            Log::warning('Could not record a visit.', ['error' => $exception->getMessage()]);

            return $response;
        }

        if ($visitor->located_at === null) {
            defer(fn () => $visitor->locate());
        }

        $response->headers->setCookie(Cookie::create(
            (string) config('visitors.cookie'),
            $visitor->visitor_key,
            now()->addYear(),
            httpOnly: true,
            sameSite: Cookie::SAMESITE_LAX,
            secure: $request->isSecure(),
        ));

        return $response;
    }

    private function shouldCount(Request $request, Response $response): bool
    {
        return config('visitors.enabled')
            && $request->isMethod('GET')
            && $response->isSuccessful()
            && ! $request->prefetch()
            && ! $request->header('X-Inertia-Partial-Component')
            && ! $request->is(...self::IGNORED_PATHS)
            && ! $request->user()?->isAdmin()
            && ! Visitor::isBot($request->userAgent())
            && ($request->header('X-Inertia') || str_contains((string) $response->headers->get('Content-Type'), 'text/html'));
    }

    /**
     * Find or start the visitor for this browser and add the page to its history.
     */
    private function record(Request $request): Visitor
    {
        $now = now();
        $path = Str::limit($request->getRequestUri(), 500, '');
        $key = (string) $request->cookie((string) config('visitors.cookie'));
        $visitor = Str::isUuid($key) ? Visitor::query()->where('visitor_key', $key)->first() : null;

        if ($visitor === null) {
            $visitor = Visitor::query()->create([
                'visitor_key' => (string) Str::uuid(),
                'user_id' => $request->user()?->id,
                'ip' => (string) $request->ip(),
                ...Visitor::describeUserAgent($request->userAgent()),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'referrer' => $this->externalReferrer($request),
                'landing_page' => $path,
                'last_page' => $path,
                'page_views' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        } else {
            $ipChanged = $visitor->ip !== $request->ip();

            $visitor->forceFill([
                'user_id' => $request->user()?->id ?? $visitor->user_id,
                'ip' => (string) $request->ip(),
                'last_page' => $path,
                'page_views' => $visitor->page_views + 1,
                'last_seen_at' => $now,
                // A new network (home Wi-Fi to mobile data) is looked up again.
                ...($ipChanged ? ['located_at' => null] : []),
            ])->save();
        }

        PageView::query()->create(['visitor_id' => $visitor->id, 'path' => $path, 'viewed_at' => $now]);

        return $visitor;
    }

    /**
     * The page that linked here, when it is another website.
     */
    private function externalReferrer(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer');
        $host = parse_url($referrer, PHP_URL_HOST);

        if ($referrer === '' || ! is_string($host) || $host === $request->getHost()) {
            return null;
        }

        return Str::limit($referrer, 500, '');
    }
}
