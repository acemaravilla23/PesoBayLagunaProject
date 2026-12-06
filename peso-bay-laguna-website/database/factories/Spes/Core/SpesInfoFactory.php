<?php

namespace Database\Factories\Spes\Core;

use App\Models\Spes\Core\SpesInfo;
use App\Models\User;
use App\Models\Spes\Personal\PersonalInfo;
use App\Models\Spes\Personal\BeneficiaryInfo;
use App\Models\Spes\Education\EducationInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesInfoFactory extends Factory
{
    protected $model = SpesInfo::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'personal_id' => PersonalInfo::factory(),
            'beneficiary_id' => BeneficiaryInfo::factory(),
            'education_id' => EducationInfo::factory(),
            'student_type' => $this->faker->randomElement(['Student', 'ALS Student', 'Out of School']),
        ];
    }
}

