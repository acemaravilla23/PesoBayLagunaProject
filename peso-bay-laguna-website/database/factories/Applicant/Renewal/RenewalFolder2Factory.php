<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalFolder2;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalFolder2Factory extends Factory
{
    protected $model = RenewalFolder2::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
            '1st_sem_regform' => $this->faker->randomElement($statuses),
            '2nd_sem_regform' => $this->faker->randomElement($statuses),
            '1st_sem_cog' => $this->faker->randomElement($statuses),
            '1st_quarter_cog' => $this->faker->randomElement($statuses),
            '1st_quarter_coe' => $this->faker->randomElement($statuses),
        ];
    }
}

