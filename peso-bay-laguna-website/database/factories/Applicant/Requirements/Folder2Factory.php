<?php

namespace Database\Factories\Applicant\Requirements;

use App\Models\Applicant\Requirements\Folder2;
use Illuminate\Database\Eloquent\Factories\Factory;

class Folder2Factory extends Factory
{
    protected $model = Folder2::class;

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

