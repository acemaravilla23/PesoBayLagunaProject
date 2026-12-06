<?php

namespace Database\Factories\Applicant\Requirements;

use App\Models\Applicant\Requirements\Folder3;
use Illuminate\Database\Eloquent\Factories\Factory;

class Folder3Factory extends Factory
{
    protected $model = Folder3::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
            'birth_cert' => $this->faker->randomElement($statuses),
            'brgy_indigency' => $this->faker->randomElement($statuses),
        ];
    }
}

