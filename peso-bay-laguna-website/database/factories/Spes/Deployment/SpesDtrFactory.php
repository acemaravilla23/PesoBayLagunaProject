<?php

namespace Database\Factories\Spes\Deployment;

use App\Models\Spes\Deployment\SpesDtr;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Deployment\Deployment;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesDtrFactory extends Factory
{
    protected $model = SpesDtr::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement(['Present', 'Absent', 'Late', 'Leave', 'Holiday']);
        $hoursWorked = $status === 'Present' ? $this->faker->randomFloat(2, 6, 8) : 0;
        $lateMinutes = $status === 'Late' ? $this->faker->numberBetween(5, 60) : 0;

        return [
            'spes_id' => Spes::factory(),
            'deployment_id' => Deployment::factory(),
            'day' => $this->faker->numberBetween(1, 60),
            'date_worked' => $this->faker->dateTimeBetween('-2 months', 'now'),
            'time_in_am' => $status !== 'Absent' ? '08:00:00' : null,
            'time_out_am' => $status !== 'Absent' ? '12:00:00' : null,
            'time_in_pm' => $status !== 'Absent' ? '13:00:00' : null,
            'time_out_pm' => $status !== 'Absent' ? '17:00:00' : null,
            'hours_worked' => $hoursWorked,
            'late_minutes' => $lateMinutes,
            'undertime_hours' => 0,
            'undertime_minutes' => 0,
            'status' => $status,
            'remarks' => $this->faker->optional()->sentence(),
        ];
    }
}

