<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingNote>
 */
class BookingNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'user_id' => User::factory()->admin(),
            'body' => fake()->sentence(),
        ];
    }
}
