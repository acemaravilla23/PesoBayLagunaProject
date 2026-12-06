<?php

namespace Database\Factories\Spes\Core;

use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesBatchFactory extends Factory
{
    protected $model = SpesBatch::class;

    public function definition(): array
    {
        $year = $this->faker->numberBetween(2022, now()->year + 1);

        // Generate start and end dates within the same year
        // Typically SPES runs during summer (March-May)
        $startDate = $this->faker->dateTimeBetween("{$year}-03-01", "{$year}-04-30");
        $endDate = $this->faker->dateTimeBetween($startDate, "{$year}-05-31");

        return [
            'spes_batch' => "SPES-AY-{$year}",
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'status' => $this->faker->randomElement(['Ongoing', 'Completed']),
        ];
    }
}

