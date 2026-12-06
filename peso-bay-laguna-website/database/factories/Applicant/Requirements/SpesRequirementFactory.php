<?php

namespace Database\Factories\Applicant\Requirements;

use App\Models\Applicant\Requirements\SpesRequirement;
use App\Models\Applicant\SpesNewApplicant;
use App\Models\Applicant\Requirements\Folder1;
use App\Models\Applicant\Requirements\Folder2;
use App\Models\Applicant\Requirements\Folder3;
use App\Models\Applicant\Requirements\Folder4;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesRequirementFactory extends Factory
{
    protected $model = SpesRequirement::class;

    public function definition(): array
    {
        return [
            'applicant_id' => SpesNewApplicant::factory(),
            'folder1_id' => Folder1::factory(),
            'folder1_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'folder2_id' => Folder2::factory(),
            'folder2_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'folder3_id' => Folder3::factory(),
            'folder3_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'folder4_id' => Folder4::factory(),
            'folder4_status' => $this->faker->randomElement(['Incomplete', 'Complete']),
            'due_date' => $this->faker->dateTimeBetween('now', '+1 month'),
        ];
    }
}

