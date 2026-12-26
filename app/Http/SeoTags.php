<?php

namespace App\Http;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Search engine and social sharing tags for the page being rendered: title, description,
 * canonical URL, Open Graph / Twitter cards and schema.org structured data (JSON-LD).
 *
 * Controllers describe their page with page(), schema() and breadcrumbs(); the tags are
 * printed in the HTML head by the server (so crawlers see them without running JavaScript)
 * and shared as the `head` prop so Inertia keeps them right on in-site navigation.
 */
class SeoTags
{
    /**
     * Paths that are never indexed: panels, account pages, payment returns and search results.
     *
     * @var array<int, string>
     */
    public const array PRIVATE_PATHS = [
        'admin', 'admin/*', 'dashboard', 'dashboard/*', 'login', 'register', 'forgot-password',
        'reset-password/*', 'verify-email', 'verify-email/*', 'confirm-password', 'payments/*',
    ];

    /**
     * Paths whose links are followed but which are not indexed themselves.
     *
     * @var array<int, string>
     */
    public const array NOINDEX_PATHS = ['search'];

    private ?string $title = null;

    private ?string $description = null;

    private ?string $image = null;

    private string $type = 'website';

    /** @var array<int, array<string, mixed>> */
    private array $schema = [];

    /** @var array<int, array{name: string, url: string}> */
    private array $breadcrumbs = [];

    /**
     * Describe the page: its own title (the site name is added), a one or two sentence
     * description and the picture to show when it is shared.
     */
    public function page(string $title, ?string $description = null, ?string $image = null, string $type = 'website'): static
    {
        $this->title = $title;
        $this->description = $description;
        $this->image = $image;
        $this->type = $type;

        return $this;
    }

    /**
     * Add a schema.org node (without @context) describing what the page is about.
     *
     * @param  array<string, mixed>  $node
     */
    public function schema(array $node): static
    {
        $this->schema[] = $node;

        return $this;
    }

    /**
     * The trail from the home page to this page, as [name => url]; the home page is added first.
     *
     * @param  array<string, string>  $trail
     */
    public function breadcrumbs(array $trail): static
    {
        $this->breadcrumbs = collect(['Home' => url('/'), ...$trail])
            ->map(fn (string $url, string $name) => ['name' => $name, 'url' => $url])
            ->values()
            ->all();

        return $this;
    }

    /**
     * The page's own title as Inertia's title callback receives it (no site name).
     */
    public function rawTitle(): string
    {
        return $this->title ?? (string) (Setting::branding()['meta_title'] ?: Setting::branding()['name']);
    }

    /**
     * The full title: "Page - Site", or the home page title from General Settings on its own.
     * Matches the title callback in resources/js/app.jsx so the browser never changes it.
     */
    public function fullTitle(): string
    {
        $branding = Setting::branding();
        $raw = $this->rawTitle();

        return $raw === $branding['meta_title'] || $raw === $branding['name'] ? $raw : "{$raw} - {$branding['name']}";
    }

    /**
     * The head elements, each with a stable data-inertia key.
     *
     * @return array<int, string>
     */
    public function tags(Request $request): array
    {
        $branding = Setting::branding();
        $description = Str::limit(Str::squish(strip_tags((string) ($this->description ?: $branding['meta_description']))), 160, '…');
        $image = $this->absoluteUrl($this->image ?: $branding['logo']);
        $canonical = $this->canonicalUrl($request);
        $robots = match (true) {
            $request->is(...self::PRIVATE_PATHS) => 'noindex, nofollow',
            $request->is(...self::NOINDEX_PATHS) => 'noindex, follow',
            default => 'index, follow, max-image-preview:large',
        };

        $meta = fn (string $key, string $attribute, string $name, ?string $content): ?string => filled($content)
            ? sprintf('<meta %s="%s" content="%s" data-inertia="%s">', $attribute, e($name), e($content), e($key))
            : null;

        $tags = [
            '<title data-inertia="">'.e($this->rawTitle()).'</title>',
            $meta('description', 'name', 'description', $description),
            $meta('robots', 'name', 'robots', $robots),
            sprintf('<link rel="canonical" href="%s" data-inertia="canonical">', e($canonical)),
            $meta('og:type', 'property', 'og:type', $this->type),
            $meta('og:url', 'property', 'og:url', $canonical),
            $meta('og:title', 'property', 'og:title', $this->fullTitle()),
            $meta('og:description', 'property', 'og:description', $description),
            $meta('og:image', 'property', 'og:image', $image),
            $meta('og:site_name', 'property', 'og:site_name', $branding['name']),
            $meta('og:locale', 'property', 'og:locale', 'en_US'),
            $meta('twitter:card', 'name', 'twitter:card', $this->image ? 'summary_large_image' : 'summary'),
            $meta('twitter:title', 'name', 'twitter:title', $this->fullTitle()),
            $meta('twitter:description', 'name', 'twitter:description', $description),
            $meta('twitter:image', 'name', 'twitter:image', $image),
        ];

        if (! $request->is(...self::PRIVATE_PATHS)) {
            $tags[] = '<script type="application/ld+json" data-inertia="schema">'.$this->jsonLd($canonical).'</script>';
        }

        return array_values(array_filter($tags));
    }

    /**
     * The address search engines should use for this page: no tracking or filter
     * parameters, except the page number of a paginated list.
     */
    private function canonicalUrl(Request $request): string
    {
        $page = (int) $request->query('page', 1);

        return $request->url().($page > 1 ? "?page={$page}" : '');
    }

    private function absoluteUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }

    /**
     * The travel agency, the website and everything the page described, as one JSON-LD graph.
     */
    private function jsonLd(string $canonical): string
    {
        $branding = Setting::branding();
        $contact = Setting::contact();
        $organizationId = url('/').'#organization';

        $organization = array_filter([
            '@type' => 'TravelAgency',
            '@id' => $organizationId,
            'name' => $branding['name'],
            'description' => $branding['meta_description'] ?: null,
            'url' => url('/'),
            'logo' => $this->absoluteUrl($branding['logo']),
            'image' => $this->absoluteUrl($branding['logo']),
            'telephone' => $contact['phone'] ?? null,
            'email' => $contact['email'] ?? null,
            'priceRange' => '৳৳',
            'address' => ! empty($contact['address']) ? [
                '@type' => 'PostalAddress',
                'streetAddress' => implode(', ', (array) $contact['address']),
                'addressLocality' => 'Dhaka',
                'addressCountry' => 'BD',
            ] : null,
            'sameAs' => collect($contact['socials'] ?? [])
                ->filter(fn (array $social) => ($social['is_active'] ?? true) && filled($social['url'] ?? null))
                ->pluck('url')
                ->values()
                ->all() ?: null,
        ]);

        $graph = [
            $organization,
            [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'url' => url('/'),
                'name' => $branding['name'],
                'publisher' => ['@id' => $organizationId],
                'inLanguage' => 'en',
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonical.'#webpage',
                'url' => $canonical,
                'name' => $this->fullTitle(),
                'isPartOf' => ['@id' => url('/').'#website'],
            ],
        ];

        if (count($this->breadcrumbs) > 1) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($this->breadcrumbs)
                    ->map(fn (array $crumb, int $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $crumb['name'],
                        'item' => $crumb['url'],
                    ])
                    ->all(),
            ];
        }

        foreach ($this->schema as $node) {
            $graph[] = ['provider' => ['@id' => $organizationId], ...$node];
        }

        // JSON_HEX_TAG keeps "</script>" in any text from closing the tag early.
        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }
}
