<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\SearchTourRequest;
use App\Http\Resources\DestinationResource;
use App\Http\Resources\TourPackageResource;
use App\Http\SeoTags;
use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\TourType;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    /**
     * Tour packages per results page.
     */
    public const int PER_PAGE = 12;

    /**
     * Show the tour packages that match the home page search.
     */
    public function index(SearchTourRequest $request, SeoTags $seo): Response
    {
        $filters = $request->filters();

        // Not indexed (see SeoTags::NOINDEX_PATHS); the title still matches the page.
        $seo->page('Search Results', 'Tour packages that match your search.');

        $packages = TourPackage::query()
            ->with('destination')
            ->search($filters)
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (TourPackage $package) => TourPackageResource::make($package)->resolve());

        return Inertia::render('Frontend/SearchResults', [
            'packages' => $packages,
            'filters' => [
                'destination' => $filters['destination'] ?? '',
                'travel_date' => $filters['travel_date'] ?? '',
                'travelers' => (int) ($filters['travelers'] ?? 1),
                'tour_type' => $filters['tour_type'] ?? '',
            ],
            'tourTypes' => TourType::options(),
            'destinations' => DestinationResource::collection(
                Destination::query()->ordered()->get()
            )->resolve(),
        ]);
    }
}
