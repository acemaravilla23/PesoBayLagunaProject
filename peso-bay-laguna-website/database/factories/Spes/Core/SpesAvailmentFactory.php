<?php

namespace Database\Factories\Spes\Core;

use App\Models\Spes\Core\SpesAvailment;
use App\Models\Spes\Core\Spes;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesAvailmentFactory extends Factory
{
    protected $model = SpesAvailment::class;

    public function definition(): array
    {
        $classification = $this->faker->randomElement(['SHS', 'College']);

        return [
            'spes_id' => Spes::factory(),
            'classification' => $classification,
            '1st_availment_id' => 1,
            '1st_availment_status' => $this->faker->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
            '2nd_availment_id' => $this->faker->optional(0.5)->randomDigit(),
            '2nd_availment_status' => $this->faker->optional(0.5)->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
            '3rd_availment_id' => $this->faker->optional(0.3)->randomDigit(),
            '3rd_availment_status' => $this->faker->optional(0.3)->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
            '4th_availment_id' => $this->faker->optional(0.1)->randomDigit(),
            '4th_availment_status' => $this->faker->optional(0.1)->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
            'status' => $this->faker->randomElement(['Ongoing', 'For Renewal', 'Completed', 'Archived']),
        ];
    }
}

