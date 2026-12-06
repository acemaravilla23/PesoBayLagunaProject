<?php

namespace Database\Factories\Spes\Education;

use App\Models\Spes\Education\ElementaryInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class ElementaryInfoFactory extends Factory
{
    protected $model = ElementaryInfo::class;

    public function definition(): array
    {
        $startYear = $this->faker->numberBetween(2011, 2014);

        return [
            'school' => $this->faker->randomElement(DataHelper::$elementarySchools),
            'degree' => $this->faker->randomElement(['With Honors', 'Graduated', 'None']),
            'year_lvl' => 'Graduated',
            'date_attended_from' => $startYear,
            'date_attended_to' => $startYear + 6,
        ];
    }
}

