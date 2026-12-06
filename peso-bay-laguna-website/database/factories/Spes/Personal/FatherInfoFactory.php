<?php

namespace Database\Factories\Spes\Personal;

use App\Models\Spes\Personal\FatherInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class FatherInfoFactory extends Factory
{
    protected $model = FatherInfo::class;

    public function definition(): array
    {
        return [
            'firstname' => $this->faker->randomElement(DataHelper::$maleFirstNames),
            'middle' => $this->faker->randomElement(DataHelper::$surnames),
            'lastname' => $this->faker->randomElement(DataHelper::$surnames),
            'suffix' => $this->faker->optional(0.2)->randomElement(['Jr', 'Sr', 'III', 'IV']),
            'contact' => DataHelper::randomPhone(),
            'occupation' => $this->faker->randomElement(DataHelper::$fatherOccupations),
        ];
    }
}

