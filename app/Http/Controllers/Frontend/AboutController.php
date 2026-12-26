<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\SeoTags;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    /**
     * Show the About page with the content admins have set.
     */
    public function index(SeoTags $seo): Response
    {
        $about = Setting::about();
        $disk = Storage::disk('public');

        $about['hero']['image'] = $about['hero']['image'] ? $disk->url($about['hero']['image']) : null;
        $about['story']['image'] = $about['story']['image'] ? $disk->url($about['story']['image']) : null;

        $seo->page('About Us', $about['hero']['subtitle'] ?? null, $about['hero']['image'] ?? $about['story']['image'] ?? null)
            ->breadcrumbs(['About Us' => route('about')]);

        return Inertia::render('Frontend/About', [
            'about' => $about,
        ]);
    }
}
