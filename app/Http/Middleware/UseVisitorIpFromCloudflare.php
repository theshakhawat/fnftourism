<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * The live site sits behind Cloudflare and the server's own proxy, so every request
 * seems to come from 127.0.0.1. Cloudflare names the visitor in CF-Connecting-IP; this
 * hands that address to TrustProxies (which runs next), so $request->ip() is the visitor's
 * for statistics, rate limits and saved requests.
 *
 * Anyone can send that header straight to the server, so it is only used when the
 * request came through Cloudflare.
 */
class UseVisitorIpFromCloudflare
{
    /**
     * Proxies on the server itself.
     *
     * @var array<int, string>
     */
    private const array LOCAL_PROXIES = ['127.0.0.0/8', '::1'];

    /**
     * Cloudflare's addresses, from https://www.cloudflare.com/ips/.
     *
     * @var array<int, string>
     */
    private const array CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /**
     * Every proxy whose X-Forwarded-For header is believed.
     *
     * @return array<int, string>
     */
    public static function trustedProxies(): array
    {
        return [...self::LOCAL_PROXIES, ...self::CLOUDFLARE];
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $visitorIp = trim((string) $request->headers->get('CF-Connecting-IP'));

        if (filter_var($visitorIp, FILTER_VALIDATE_IP) !== false && $this->cameThroughCloudflare($request)) {
            $request->headers->set('X-Forwarded-For', $visitorIp);
        }

        return $next($request);
    }

    /**
     * Whether the last address before the server's own proxy is Cloudflare's. When that proxy
     * does not pass any address on, Cloudflare's header is all there is, so it is accepted.
     */
    private function cameThroughCloudflare(Request $request): bool
    {
        $addresses = [
            ...array_map(trim(...), explode(',', (string) $request->headers->get('X-Forwarded-For'))),
            (string) $request->server->get('REMOTE_ADDR'),
        ];

        foreach (array_reverse(array_filter($addresses)) as $address) {
            if (! IpUtils::checkIp($address, self::LOCAL_PROXIES)) {
                return IpUtils::checkIp($address, self::CLOUDFLARE);
            }
        }

        return true;
    }
}
