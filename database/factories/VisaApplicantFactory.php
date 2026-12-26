<?php

namespace Database\Factories;

use App\Models\VisaApplicant;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisaApplicant>
 */
class VisaApplicantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visa_application_id' => VisaApplication::factory(),
            'position' => 1,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '018'.fake()->numerify('########'),
        ];
    }
}
