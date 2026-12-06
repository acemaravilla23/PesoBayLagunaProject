<?php

namespace Database\Factories\Spes\Education;

use App\Models\Spes\Education\SecondaryInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class SecondaryInfoFactory extends Factory
{
    protected $model = SecondaryInfo::class;

    public function definition(): array
    {
        $startYear = $this->faker->numberBetween(2017, 2020);
        $isGraduated = $this->faker->boolean(70);

        return [
            'school' => $this->faker->randomElement(DataHelper::$secondarySchools),
            'degree' => $this->faker->randomElement(['With Honors', 'Graduated', 'None']),
            'year_lvl' => $isGraduated ? 'Graduated' : $this->faker->randomElement(['Grade 11', 'Grade 12']),
            'date_attended_from' => $startYear,
            'date_attended_to' => $isGraduated ? $startYear + 6 : now()->year,
        ];
    }
}

