<?php

namespace Database\Factories\Applicant;

use App\Models\Applicant\SpesNewApplicant;
use App\Models\Spes\Core\SpesInfo;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesNewApplicantFactory extends Factory
{
    protected $model = SpesNewApplicant::class;

    public function definition(): array
    {
        $classification = $this->faker->randomElement(['SHS', 'College']);
        $district = $this->faker->randomElement(['Local', 'Provincial']);

        return [
            'spes_info_id' => SpesInfo::factory(),
            'requirement_status' => $this->faker->randomElement(['Pending', 'Complete', 'Incomplete']),
            'exam_status' => $this->faker->randomElement(['Pending', 'Ongoing', 'Done', 'Passed', 'Failed']),
            'interview_status' => $this->faker->randomElement(['Pending', 'Ongoing', 'Done', 'Passed', 'Failed']),
            'classification' => $classification,
            'spes_batch_id' => SpesBatch::factory(),
            'batch' => $district === 'Local' ? 'A' : 'B',
            'district' => $district,
            'status' => $this->faker->randomElement([
                'Pending', 'For Examination', 'Scheduled Examination',
                'For Interview', 'Scheduled Interview', 'For Verification',
                'Approved', 'Rejected', 'Archived'
            ]),
        ];
    }
}

