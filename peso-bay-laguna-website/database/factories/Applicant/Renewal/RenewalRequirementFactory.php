<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalRequirement;
use App\Models\Spes\Core\Spes;
use App\Models\Applicant\Renewal\RenewalFolder1;
use App\Models\Applicant\Renewal\RenewalFolder2;
use App\Models\Applicant\Renewal\RenewalFolder3;
use App\Models\Applicant\Renewal\RenewalFolder4;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalRequirementFactory extends Factory
{
    protected $model = RenewalRequirement::class;

    public function definition(): array
    {
        return [
            'spes_id' => Spes::factory(),
            'renewal_folder1_id' => RenewalFolder1::factory(),
            'renewal_folder1_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'renewal_folder2_id' => RenewalFolder2::factory(),
            'renewal_folder2_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'renewal_folder3_id' => RenewalFolder3::factory(),
            'renewal_folder3_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'renewal_folder4_id' => RenewalFolder4::factory(),
            'renewal_folder4_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'due_date' => $this->faker->dateTimeBetween('now', '+2 months'),
        ];
    }
}

