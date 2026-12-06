<?php

namespace Database\Factories\Spes\Availment;

use App\Models\Spes\Availment\FourthAvailment;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class FourthAvailmentFactory extends Factory
{
    protected $model = FourthAvailment::class;

    public function definition(): array
    {
        $availFrom = $this->faker->dateTimeBetween('2027-04-01', '2027-05-31');
        $availTo = $this->faker->dateTimeBetween('2027-06-01', '2027-07-31');

        return [
            'spes_id' => Spes::factory(),
            'spes_batch_id' => SpesBatch::factory(),
            'avail_from' => $availFrom,
            'avail_to' => $availTo,
            'status' => $this->faker->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
        ];
    }
}

