<?php

namespace Database\Factories;

use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstSeen = fake()->dateTimeBetween('-60 days');
        $page = fake()->randomElement(['/', '/packages', '/destinations', '/visa', '/services', '/contact']);

        return [
            'visitor_key' => (string) Str::uuid(),
            'ip' => fake()->ipv4(),
            'country_code' => 'BD',
            'country' => 'Bangladesh',
            'region' => 'Dhaka Division',
            'city' => 'Dhaka',
            'isp' => fake()->randomElement(['Grameenphone', 'Robi Axiata', 'Banglalink', 'Link3 Technologies']),
            'device' => fake()->randomElement([Visitor::DEVICE_MOBILE, Visitor::DEVICE_DESKTOP, Visitor::DEVICE_TABLET]),
            'os' => fake()->randomElement(['Android', 'Windows', 'iOS', 'macOS']),
            'browser' => fake()->randomElement(['Chrome', 'Safari', 'Edge', 'Firefox']),
            'user_agent' => fake()->userAgent(),
            'referrer' => fake()->optional()->randomElement(['https://www.google.com/', 'https://www.facebook.com/']),
            'landing_page' => $page,
            'last_page' => $page,
            'page_views' => 1,
            'located_at' => $firstSeen,
            'first_seen_at' => $firstSeen,
            'last_seen_at' => $firstSeen,
        ];
    }

    /**
     * A visitor whose location has not been looked up yet.
     */
    public function unlocated(): static
    {
        return $this->state(fn () => [
            'country_code' => null, 'country' => null, 'region' => null, 'city' => null, 'isp' => null, 'located_at' => null,
        ]);
    }
}
