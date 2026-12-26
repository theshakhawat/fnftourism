<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\Visa;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * sitemap.xml and robots.txt, so search engines find every public page.
 */
class SitemapController extends Controller
{
    /**
     * How long the sitemap is kept before it is built again, in minutes.
     */
    public const int CACHE_MINUTES = 60;

    /**
     * Every public page: the main pages, tour packages, destinations, visas and blog posts.
     */
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml:'.url('/'), now()->addMinutes(self::CACHE_MINUTES), fn (): string => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Crawl everything public; keep the panels, payment returns and search results out.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /payments/',
            'Disallow: /search',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function build(): string
    {
        $disk = Storage::disk('public');
        $entries = [
            $this->entry(route('home'), null, 'daily', '1.0'),
            $this->entry(route('packages.index'), TourPackage::query()->max('updated_at'), 'daily', '0.9'),
            $this->entry(route('destinations.index'), Destination::query()->max('updated_at'), 'weekly', '0.8'),
            $this->entry(route('visas.index'), Visa::query()->published()->max('updated_at'), 'weekly', '0.8'),
            $this->entry(route('services.index'), null, 'monthly', '0.7'),
            $this->entry(route('blog.index'), BlogPost::query()->published()->max('updated_at'), 'daily', '0.7'),
            $this->entry(route('about'), null, 'monthly', '0.5'),
            $this->entry(route('contact'), null, 'monthly', '0.5'),
        ];

        foreach (TourPackage::query()->ordered()->get(['id', 'slug', 'title', 'image', 'updated_at']) as $package) {
            $entries[] = $this->entry(route('packages.show', $package), $package->updated_at, 'weekly', '0.8', $package->image ? $disk->url($package->image) : null, $package->title);
        }

        foreach (Destination::query()->ordered()->get(['id', 'slug', 'name', 'image', 'updated_at']) as $destination) {
            $entries[] = $this->entry(route('destinations.show', $destination), $destination->updated_at, 'weekly', '0.7', $destination->image ? $disk->url($destination->image) : null, $destination->name);
        }

        foreach (Visa::query()->published()->ordered()->get(['id', 'slug', 'title', 'image', 'updated_at']) as $visa) {
            $entries[] = $this->entry(route('visas.show', $visa), $visa->updated_at, 'monthly', '0.7', $visa->image ? $disk->url($visa->image) : null, $visa->title);
        }

        foreach (BlogPost::query()->published()->latest('published_at')->get(['id', 'slug', 'title', 'image', 'updated_at']) as $post) {
            $entries[] = $this->entry(route('blog.show', $post), $post->updated_at, 'monthly', '0.6', $post->imageUrl(), $post->title);
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n"
            .implode("\n", $entries)."\n"
            .'</urlset>'."\n";
    }

    private function entry(string $url, Carbon|string|null $lastModified, string $frequency, string $priority, ?string $image = null, ?string $imageTitle = null): string
    {
        $xml = '  <url><loc>'.e($url).'</loc>';

        if ($lastModified !== null) {
            $xml .= '<lastmod>'.Carbon::parse($lastModified)->toAtomString().'</lastmod>';
        }

        $xml .= "<changefreq>{$frequency}</changefreq><priority>{$priority}</priority>";

        if ($image !== null) {
            $absolute = str_starts_with($image, 'http') ? $image : url($image);
            $xml .= '<image:image><image:loc>'.e($absolute).'</image:loc>'.($imageTitle ? '<image:title>'.e($imageTitle).'</image:title>' : '').'</image:image>';
        }

        return $xml.'</url>';
    }
}
