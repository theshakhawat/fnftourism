<?php

namespace Database\Factories;

use App\Models\PageView;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageView>
 */
class PageViewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_id' => Visitor::factory(),
            'path' => fake()->randomElement(['/', '/packages', '/destinations', '/visa', '/services', '/contact']),
            'viewed_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }
}
