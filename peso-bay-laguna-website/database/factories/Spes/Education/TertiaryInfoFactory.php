<?php

namespace Database\Factories\Spes\Education;

use App\Models\Spes\Education\TertiaryInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class TertiaryInfoFactory extends Factory
{
    protected $model = TertiaryInfo::class;

    public function definition(): array
    {
        $startYear = $this->faker->numberBetween(2023, now()->year);
        $yearLevel = $this->faker->numberBetween(1, 4);

        return [
            'school' => $this->faker->randomElement(DataHelper::$tertiarySchools),
            'degree' => $this->faker->randomElement(DataHelper::$tertiaryCourses),
            'year_lvl' => $yearLevel . ($yearLevel == 1 ? 'st' : ($yearLevel == 2 ? 'nd' : ($yearLevel == 3 ? 'rd' : 'th'))) . ' Year',
            'date_attended_from' => $startYear,
            'date_attended_to' => $startYear + 4,
        ];
    }
}

