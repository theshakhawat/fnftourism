<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\TourPackage;
use App\Models\TourType;
use Database\Seeders\Concerns\LoadsTourCatalog;
use Database\Seeders\Concerns\StoresSeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TourPackageSeeder extends Seeder
{
    use LoadsTourCatalog;
    use StoresSeedImages;

    /**
     * Seed every place in the tour catalogue as a tour package of its country.
     */
    public function run(): void
    {
        $destinations = Destination::query()->pluck('id', 'slug');
        $tourTypes = TourType::query()->pluck('id', 'slug');

        foreach ($this->tourCatalog()['packages'] as $order => $package) {
            TourPackage::updateOrCreate(
                ['slug' => Str::slug($package['title'])],
                [
                    'destination_id' => $destinations[$package['destination']] ?? null,
                    'title' => $package['title'],
                    'tour_type_id' => $tourTypes[$package['tour_type']],
                    'duration_days' => $package['days'],
                    'duration_nights' => $package['nights'],
                    'price' => $package['price'],
                    'child_price' => intdiv($package['price'] * 7, 1000) * 100,
                    'max_children' => 6,
                    'max_infants' => 3,
                    'image' => $this->storeSeedImage($package['image']),
                    'overview' => $package['overview'],
                    'highlights' => $package['highlights'],
                    'itinerary' => $package['itinerary'],
                    'inclusions' => ['hotel', 'transport', 'meals'],
                    'included' => $package['included'],
                    'excluded' => $package['excluded'],
                    'group_size' => $package['group_size'],
                    'languages' => $package['languages'],
                    'map_embed_url' => $package['map_embed_url'],
                    'is_featured' => in_array($package['title'], $this->featuredPackages, true),
                    'sort_order' => $order + 1,
                ],
            );
        }
    }
}
