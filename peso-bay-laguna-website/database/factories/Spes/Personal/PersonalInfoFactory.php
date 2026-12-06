<?php

namespace Database\Factories\Spes\Personal;

use App\Models\Spes\Personal\PersonalInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonalInfoFactory extends Factory
{
    protected $model = PersonalInfo::class;

    public function definition(): array
    {
        $sex = $this->faker->randomElement(['Male', 'Female']);
        $firstname = $sex === 'Male'
            ? $this->faker->randomElement(DataHelper::$maleFirstNames)
            : $this->faker->randomElement(DataHelper::$femaleFirstNames);
        $lastname = $this->faker->randomElement(DataHelper::$surnames);
        $middlename = $this->faker->randomElement(DataHelper::$surnames);

        $birthdate = $this->faker->dateTimeBetween('2005-01-01', '2008-12-31');
        $age = DataHelper::calculateAge($birthdate);
        $birthplace = $this->faker->randomElement(array_merge(['Bay, Laguna'], DataHelper::$luzonCities));

        return [
            'profile_pic' => null,
            'firstname' => $firstname,
            'middle' => $middlename,
            'lastname' => $lastname,
            'suffix' => $sex === 'Male' ? $this->faker->optional(0.1)->randomElement(['Jr', 'Sr', 'III']) : null,
            'sex' => $sex,
            'birthdate' => $birthdate,
            'birthplace' => $birthplace,
            'age' => $age,
            'citizenship' => 'Filipino',
            'civil_status' => 'Single',
        ];
    }
}

