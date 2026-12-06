<?php

namespace Database\Factories\Applicant;

use App\Models\Applicant\SpesExam;
use App\Models\Applicant\SpesNewApplicant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesExamFactory extends Factory
{
    protected $model = SpesExam::class;

    public function definition(): array
    {
        return [
            'applicant_id' => SpesNewApplicant::factory(),
            'examinee' => $this->faker->name(),
            'exam_batch' => $this->faker->randomElement(['Batch A', 'Batch B', 'Batch C']),
            'exam_schedule' => $this->faker->dateTimeBetween('now', '+1 month'),
            'exam_location' => 'Municipal Hall of Bay, Laguna',
            'exam_building' => 'Main Building',
            'exam_room' => $this->faker->randomElement(['Room 101', 'Room 102', 'Room 103', 'Function Hall']),
            'results' => $this->faker->randomElement(['Pending', 'For Exam', 'Passed', 'Failed', 'Ongoing']),
        ];
    }
}

