<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalFolder3;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalFolder3Factory extends Factory
{
    protected $model = RenewalFolder3::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
            'birth_cert' => $this->faker->randomElement($statuses),
            'brgy_indigency' => $this->faker->randomElement($statuses),
        ];
    }
}

