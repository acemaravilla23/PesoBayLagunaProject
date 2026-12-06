<?php

namespace Database\Factories\Spes\Personal;

use App\Models\Spes\Personal\Gsis;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class GsisFactory extends Factory
{
    protected $model = Gsis::class;

    public function definition(): array
    {
        $relationship = $this->faker->randomElement(['Father', 'Mother', 'Grandfather', 'Grandmother']);
        $sex = in_array($relationship, ['Father', 'Grandfather']) ? 'Male' : 'Female';

        $firstname = $sex === 'Male'
            ? $this->faker->randomElement(DataHelper::$maleFirstNames)
            : $this->faker->randomElement(DataHelper::$femaleFirstNames);

        return [
            'firstname' => $firstname,
            'middle' => $this->faker->randomElement(DataHelper::$surnames),
            'lastname' => $this->faker->randomElement(DataHelper::$surnames),
            'suffix' => $sex === 'Male' ? $this->faker->optional(0.2)->randomElement(['Jr', 'Sr', 'III']) : null,
            'relationship' => $relationship,
        ];
    }
}

