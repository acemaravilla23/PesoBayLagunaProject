<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalFolder4;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalFolder4Factory extends Factory
{
    protected $model = RenewalFolder4::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
            'endorsement_renewal' => $this->faker->randomElement($statuses),
            'application_form' => $this->faker->randomElement($statuses),
            'coe' => $this->faker->randomElement($statuses),
            'school_cert' => $this->faker->randomElement($statuses),
            '1st_sem_regform' => $this->faker->randomElement($statuses),
            '2nd_sem_regform' => $this->faker->randomElement($statuses),
            'brgy_indigency' => $this->faker->randomElement($statuses),
            '1st_sem_cog' => $this->faker->randomElement($statuses),
            '1st_quarter_cog' => $this->faker->randomElement($statuses),
            '1st_quarter_coe' => $this->faker->randomElement($statuses),
            'birth_cert' => $this->faker->randomElement($statuses),
        ];
    }
}

