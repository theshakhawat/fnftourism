<?php

namespace Database\Seeders;

use App\Models\Destination;
use Database\Seeders\Concerns\LoadsTourCatalog;
use Database\Seeders\Concerns\StoresSeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DestinationSeeder extends Seeder
{
    use LoadsTourCatalog;
    use StoresSeedImages;

    /**
     * Seed the countries of the tour catalogue as destinations.
     */
    public function run(): void
    {
        foreach ($this->tourCatalog()['destinations'] as $destination) {
            Destination::updateOrCreate(
                ['slug' => Str::slug($destination['name'])],
                [
                    'name' => $destination['name'],
                    'location' => $destination['location'],
                    'image' => $this->storeSeedImage($destination['image']),
                    'is_featured' => true,
                    'sort_order' => $destination['sort_order'],
                ],
            );
        }
    }
}
