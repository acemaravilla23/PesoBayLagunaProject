<?php

namespace Database\Factories\Spes\Availment;

use App\Models\Spes\Availment\FirstAvailment;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class FirstAvailmentFactory extends Factory
{
    protected $model = FirstAvailment::class;

    public function definition(): array
    {
        $availFrom = $this->faker->dateTimeBetween('2024-04-01', '2024-05-31');
        $availTo = $this->faker->dateTimeBetween('2024-06-01', '2024-07-31');

        return [
            'spes_id' => Spes::factory(),
            'spes_batch_id' => SpesBatch::factory(),
            'avail_from' => $availFrom,
            'avail_to' => $availTo,
            'status' => $this->faker->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
        ];
    }
}

