<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Http\SeoTags;
use App\Models\Service;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    /**
     * Show every published service, with the home page highlights as reasons to book.
     */
    public function index(SeoTags $seo): Response
    {
        $seo->page('Our Services', 'Tour packages, hotel booking, transport, visa assistance and group or corporate tours: everything you need for a smooth journey.')
            ->breadcrumbs(['Services' => route('services.index')]);

        $highlights = Setting::home()['highlights'];

        return Inertia::render('Frontend/Services', [
            'services' => ServiceResource::collection(
                Service::query()->published()->ordered()->get()
            )->resolve(),
            'highlights' => $highlights['is_visible'] ? $highlights['items'] : [],
        ]);
    }
}
