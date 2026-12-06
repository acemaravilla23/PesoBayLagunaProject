<?php

namespace Database\Factories\Spes\Deployment;

use App\Models\Spes\Deployment\Deployment;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Core\SpesAvailment;
use App\Models\Spes\Deployment\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeploymentFactory extends Factory
{
    protected $model = Deployment::class;

    public function definition(): array
    {
        $startDate = $this->faker->dateTimeBetween('2024-04-01', '2024-05-15');
        $endDate = $this->faker->dateTimeBetween('2024-06-15', '2024-07-31');

        $positions = [
            'Administrative Assistant', 'Data Entry Clerk', 'Office Assistant', 'Filing Clerk',
            'Customer Service Representative', 'Document Controller', 'Receptionist', 'Encoder',
            'Records Officer', 'Inventory Clerk', 'Library Assistant', 'Research Assistant'
        ];

        $departments = [
            'Admin', 'Human Resources', 'Finance', 'Operations', 'Records', 'Library',
            'IT Department', 'Customer Service', 'Research', 'General Services'
        ];

        return [
            'spes_id' => Spes::factory(),
            'availment_id' => SpesAvailment::factory(),
            'org_id' => Organization::factory(),
            'position_title' => $this->faker->randomElement($positions),
            'department' => $this->faker->randomElement($departments),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'supervisor_name' => $this->faker->name(),
            'supervisor_contact' => '09' . $this->faker->numerify('#########'),
            'work_schedule' => json_encode([
                'days' => 'Monday to Friday',
                'time' => '8:00 AM - 5:00 PM'
            ]),
            'status' => $this->faker->randomElement(['Active', 'Completed', 'Terminated']),
        ];
    }
}

