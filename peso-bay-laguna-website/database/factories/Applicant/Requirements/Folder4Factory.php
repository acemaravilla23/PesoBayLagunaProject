<?php

namespace Database\Factories\Applicant\Requirements;

use App\Models\Applicant\Requirements\Folder4;
use Illuminate\Database\Eloquent\Factories\Factory;

class Folder4Factory extends Factory
{
    protected $model = Folder4::class;

    public function definition(): array
    {
        $statuses = ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'];

        return [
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

