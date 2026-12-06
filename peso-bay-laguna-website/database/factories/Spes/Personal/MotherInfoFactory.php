<?php

namespace Database\Factories\Spes\Personal;

use App\Models\Spes\Personal\MotherInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class MotherInfoFactory extends Factory
{
    protected $model = MotherInfo::class;

    public function definition(): array
    {
        return [
            'firstname' => $this->faker->randomElement(DataHelper::$femaleFirstNames),
            'middle' => $this->faker->randomElement(DataHelper::$surnames),
            'lastname' => $this->faker->randomElement(DataHelper::$surnames),
            'suffix' => null,
            'contact' => DataHelper::randomPhone(),
            'occupation' => $this->faker->randomElement(DataHelper::$motherOccupations),
        ];
    }
}

