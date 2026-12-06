<?php

namespace Database\Factories\Applicant;

use App\Models\Applicant\SpesInterview;
use App\Models\Applicant\SpesNewApplicant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesInterviewFactory extends Factory
{
    protected $model = SpesInterview::class;

    public function definition(): array
    {
        return [
            'applicant_id' => SpesNewApplicant::factory(),
            'interviewee' => $this->faker->name(),
            'interview_batch' => $this->faker->randomElement(['Batch A', 'Batch B', 'Batch C']),
            'interview_schedule' => $this->faker->dateTimeBetween('+1 week', '+2 months'),
            'interview_location' => 'Municipal Hall of Bay, Laguna',
            'interview_building' => 'Main Building',
            'interview_room' => $this->faker->randomElement(['Conference Room', 'Room 201', 'Room 202']),
            'results' => $this->faker->randomElement(['Pending', 'For Interview', 'Passed', 'Failed', 'Ongoing']),
        ];
    }
}

