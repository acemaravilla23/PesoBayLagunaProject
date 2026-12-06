<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalFolder1;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalFolder1Factory extends Factory
{
    protected $model = RenewalFolder1::class;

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

