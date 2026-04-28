<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+1 month');
        $end = (clone $start)->modify('+1 hour');

        return [
            'room_id' => fake()->numberBetween(1, 10),
            'uid' => 'employee-'.fake()->unique()->numberBetween(1, 100000),
            'start_time' => $start,
            'end_time' => $end,
        ];
    }
}
