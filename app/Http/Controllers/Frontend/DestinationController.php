<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Resources\DestinationResource;
use App\Http\Resources\TourPackageResource;
use App\Http\SeoTags;
use App\Models\Destination;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DestinationController extends Controller
{
    /**
     * Show every destination with how many tours go there.
     */
    public function index(SeoTags $seo): Response
    {
        $seo->page('Destinations', 'Explore tour packages to top destinations in Bangladesh and around the world.')
            ->breadcrumbs(['Destinations' => route('destinations.index')]);

        return Inertia::render('Frontend/Destinations', [
            'destinations' => DestinationResource::collection(
                Destination::query()->withCount('tourPackages')->ordered()->get()
            )->resolve(),
        ]);
    }

    /**
     * Show one destination with all of its tour packages.
     */
    public function show(SeoTags $seo, Destination $destination): Response
    {
        $count = $destination->tourPackages()->count();
        $image = $destination->image ? Storage::disk('public')->url($destination->image) : null;

        $seo->page(
            "{$destination->name} Tour Packages",
            "Browse {$count} ".Str::plural('tour package', $count)." to {$destination->name} with prices, durations and booking support.",
            $image,
        )
            ->breadcrumbs(['Destinations' => route('destinations.index'), $destination->name => route('destinations.show', $destination)])
            ->schema(array_filter([
                '@type' => 'TouristDestination',
                'name' => $destination->name,
                'url' => route('destinations.show', $destination),
                'image' => $image,
                'containedInPlace' => $destination->location ? ['@type' => 'Place', 'name' => $destination->location] : null,
            ]));

        return Inertia::render('Frontend/DestinationDetails', [
            'destination' => DestinationResource::make($destination->loadCount('tourPackages'))->resolve(),
            'packages' => TourPackageResource::collection(
                $destination->tourPackages()->ordered()->get()
            )->resolve(),
        ]);
    }
}
