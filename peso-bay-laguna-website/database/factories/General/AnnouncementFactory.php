<?php

namespace Database\Factories\General;

use App\Models\General\Announcement;
use App\Models\User;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(),
            'content' => $this->faker->paragraphs(3, true),
            'announcement_type' => $this->faker->randomElement([
                'General', 'Urgent', 'Event', 'Application', 'Orientation', 'Deployment', 'Payroll'
            ]),
            'target_audience' => $this->faker->randomElement(['All', 'Applicants', 'SPES', 'Staff']),
            'spes_batch_id' => $this->faker->optional(0.7)->randomElement([1, 2, 3]),
            'district' => $this->faker->randomElement(['All', 'Local', 'Provincial']),
            'priority' => $this->faker->randomElement(['Low', 'Normal', 'High', 'Critical']),
            'publish_date' => $this->faker->dateTimeBetween('-1 month', '+1 month'),
            'expiry_date' => $this->faker->optional()->dateTimeBetween('+1 month', '+3 months'),
            'is_published' => $this->faker->boolean(80),
            'created_by' => User::factory(),
        ];
    }
}

