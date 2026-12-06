<?php

namespace Database\Factories\Spes\Personal;

use App\Models\Spes\Personal\BeneficiaryInfo;
use App\Models\Spes\Personal\Gsis;
use App\Models\Spes\Personal\FatherInfo;
use App\Models\Spes\Personal\MotherInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class BeneficiaryInfoFactory extends Factory
{
    protected $model = BeneficiaryInfo::class;

    public function definition(): array
    {
        return [
            'gsis_id' => Gsis::factory(),
            'father_id' => FatherInfo::factory(),
            'mother_id' => MotherInfo::factory(),
            'beneficiary_status' => $this->faker->randomElement([
                'Living together', 'Solo Parent', 'Separated', 'Local', 'Indigenous People'
            ]),
        ];
    }
}

