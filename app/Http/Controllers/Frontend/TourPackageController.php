<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\PackageFilterRequest;
use App\Http\Requests\Frontend\StoreBookingRequest;
use App\Http\Resources\TourPackageResource;
use App\Http\SeoTags;
use App\Models\TourPackage;
use App\Models\TourType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TourPackageController extends Controller
{
    /**
     * Number of packages on each page of the list.
     */
    private const int PER_PAGE = 9;

    /**
     * List every tour package, a page at a time, with an optional search and tour type filter.
     */
    public function index(PackageFilterRequest $request, SeoTags $seo): Response
    {
        $filters = $request->filters();

        $seo->page('Tour Packages', 'Browse all our tour packages across Bangladesh and abroad, with prices, itineraries and online booking.')
            ->breadcrumbs(['Tour Packages' => route('packages.index')]);

        $packages = TourPackage::query()
            ->with('destination')
            ->search($filters)
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (TourPackage $package) => TourPackageResource::make($package)->resolve());

        return Inertia::render('Frontend/Packages', [
            'packages' => $packages,
            'filters' => [
                'destination' => $filters['destination'] ?? '',
                'tour_type' => $filters['tour_type'] ?? '',
            ],
            'tourTypes' => TourType::options(),
        ]);
    }

    /**
     * Show a tour package with its itinerary, what is included and the booking form.
     */
    public function show(Request $request, SeoTags $seo, TourPackage $tourPackage): Response
    {
        $tourPackage->load(['destination', 'tourType']);
        $this->describeForSearchEngines($seo, $tourPackage);

        $related = TourPackage::query()
            ->with('destination')
            ->whereKeyNot($tourPackage->id)
            ->orderByRaw('case when destination_id = ? then 0 else 1 end', [$tourPackage->destination_id ?? 0])
            ->ordered()
            ->take(3)
            ->get();

        return Inertia::render('Frontend/PackageDetails', [
            'tourPackage' => [
                'id' => $tourPackage->id,
                'slug' => $tourPackage->slug,
                'title' => $tourPackage->title,
                'destination' => $tourPackage->destination
                    ? ['name' => $tourPackage->destination->name, 'slug' => $tourPackage->destination->slug]
                    : null,
                'tour_type' => $tourPackage->tourType?->name,
                'duration' => $tourPackage->duration_label,
                'price' => $tourPackage->price,
                'child_price' => $tourPackage->child_price,
                'max_children' => $tourPackage->max_children,
                'max_infants' => $tourPackage->max_infants,
                'image' => $tourPackage->imageUrl(),
                'overview' => $tourPackage->overview,
                'highlights' => $tourPackage->highlights ?? [],
                'itinerary' => $tourPackage->itinerary ?? [],
                'inclusions' => $tourPackage->inclusions ?? [],
                'included' => $tourPackage->included ?? [],
                'excluded' => $tourPackage->excluded ?? [],
                'group_size' => $tourPackage->group_size,
                'languages' => $tourPackage->languages,
                'map_embed_url' => $tourPackage->map_embed_url,
            ],
            'related' => TourPackageResource::collection($related)->resolve(),
            'trip' => $this->searchedTrip($request),
        ]);
    }

    /**
     * Title, description and a TouristTrip with its price for search results.
     */
    private function describeForSearchEngines(SeoTags $seo, TourPackage $tourPackage): void
    {
        $url = route('packages.show', $tourPackage);
        $description = $tourPackage->overview
            ?: "{$tourPackage->title}: a {$tourPackage->duration_label} tour package"
                .($tourPackage->destination ? " to {$tourPackage->destination->name}" : '').', with itinerary, price and online booking.';

        $seo->page($tourPackage->title, $description, $tourPackage->imageUrl())
            ->breadcrumbs([
                'Tour Packages' => route('packages.index'),
                ...($tourPackage->destination ? [$tourPackage->destination->name => route('destinations.show', $tourPackage->destination)] : []),
                $tourPackage->title => $url,
            ])
            ->schema(array_filter([
                '@type' => 'TouristTrip',
                'name' => $tourPackage->title,
                'description' => Str::limit(Str::squish((string) $tourPackage->overview), 300) ?: null,
                'url' => $url,
                'image' => $tourPackage->imageUrl(),
                'touristType' => $tourPackage->tourType?->name,
                'itinerary' => $tourPackage->destination ? ['@type' => 'TouristDestination', 'name' => $tourPackage->destination->name] : null,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => $tourPackage->price,
                    'priceCurrency' => 'BDT',
                    'availability' => 'https://schema.org/InStock',
                    'url' => $url,
                ],
            ]));
    }

    /**
     * Travel date and adults carried over from the search results link
     * (/packages/{slug}?travel_date=2027-01-10&adults=2), to prefill the booking form.
     * Values a booking would not accept are left out.
     *
     * @return array{travel_date: string, adults: int}
     */
    private function searchedTrip(Request $request): array
    {
        $date = (string) $request->query('travel_date', '');
        $isBookableDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
            && strtotime($date) !== false
            && $date >= today()->toDateString()
            && $date < today()->addYears(2)->toDateString();

        $adults = filter_var($request->query('adults'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => StoreBookingRequest::MAX_ADULTS],
        ]);

        return [
            'travel_date' => $isBookableDate ? $date : '',
            'adults' => $adults === false ? 1 : $adults,
        ];
    }
}
