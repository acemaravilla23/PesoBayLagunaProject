<?php

namespace Database\Factories\Spes\Education;

use App\Models\Spes\Education\TechvocInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class TechvocInfoFactory extends Factory
{
    protected $model = TechvocInfo::class;

    public function definition(): array
    {
        $startYear = $this->faker->numberBetween(2020, 2023);

        return [
            'school' => $this->faker->optional()->randomElement([
                'TESDA - Laguna', 'Bay Technical Institute', 'Don Bosco Technical College'
            ]),
            'degree' => $this->faker->optional()->randomElement([
                'Computer System Servicing NC II', 'Cookery NC II', 'Electrical Installation NC II',
                'Automotive Servicing NC II', 'Shielded Metal Arc Welding NC II'
            ]),
            'year_lvl' => $this->faker->optional()->randomElement(['Completed', 'Ongoing']),
            'date_attended_from' => $startYear,
            'date_attended_to' => $startYear + 1,
        ];
    }
}

