<?php

namespace Database\Seeders\Concerns;

trait LoadsTourCatalog
{
    /**
     * Package titles shown first on the home page.
     *
     * @var array<int, string>
     */
    protected array $featuredPackages = [
        "Cox's Bazar Beach Holiday", 'Sundarban Mangrove Adventure', 'Darjeeling Hills & Tiger Hill', 'Pokhara Lake & Mountains',
        'Bali Island Holiday', 'Phuket & Phi Phi Islands', 'Dubai City & Desert Safari', 'Kashmir Paradise Tour',
    ];

    /**
     * The countries and tour packages in database/seeders/data/tour-catalog.json.
     * Every country is a destination; every place under it is a tour package.
     *
     * @return array{destinations: array<int, array<string, mixed>>, packages: array<int, array<string, mixed>>}
     */
    protected function tourCatalog(): array
    {
        return json_decode(
            (string) file_get_contents(database_path('seeders/data/tour-catalog.json')),
            associative: true,
            flags: JSON_THROW_ON_ERROR,
        );
    }
}
