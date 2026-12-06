<?php

namespace Database\Factories\Applicant\Requirements;

use App\Models\Applicant\Requirements\Folder1;
use Illuminate\Database\Eloquent\Factories\Factory;

class Folder1Factory extends Factory
{
    protected $model = Folder1::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
            'application_form' => $this->faker->randomElement($statuses),
            'employment_cert' => $this->faker->randomElement($statuses),
            'school_cert' => $this->faker->randomElement($statuses),
        ];
    }
}

