<?php

namespace Database\Factories\Logs;

use App\Models\Logs\PesoLogbook;
use App\Models\User;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class PesoLogbookFactory extends Factory
{
    protected $model = PesoLogbook::class;

    public function definition(): array
    {
        $visitorType = $this->faker->randomElement([
            'Walk-in Applicant', 'SPES Student', 'Partner Organization',
            'Government Official', 'General Public', 'Other'
        ]);

        $purpose = $this->faker->randomElement([
            'Application Inquiry', 'Document Submission', 'Follow-up',
            'Interview', 'Examination', 'Orientation', 'Complaint',
            'Partnership Inquiry', 'Other'
        ]);

        $timeIn = $this->faker->time('H:i:s', '17:00:00');
        $hasLeft = $this->faker->boolean(70);

        return [
            'log_date' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'log_time' => $timeIn,
            'visitor_type' => $visitorType,
            'visitor_name' => $this->faker->name(),
            'contact_number' => DataHelper::randomPhone(),
            'address' => $this->faker->randomElement(DataHelper::$barangays) . ', Bay, Laguna',
            'organization' => $this->faker->optional()->company(),
            'purpose' => $purpose,
            'purpose_details' => $this->faker->optional()->sentence(),
            'time_in' => $timeIn,
            'time_out' => $hasLeft ? $this->faker->time('H:i:s', '18:00:00') : null,
            'attended_by' => User::factory(),
            'action_taken' => $this->faker->optional()->sentence(),
            'remarks' => $this->faker->optional()->sentence(),
        ];
    }
}

