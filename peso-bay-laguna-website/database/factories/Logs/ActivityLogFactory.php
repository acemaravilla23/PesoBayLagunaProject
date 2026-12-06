<?php

namespace Database\Factories\Logs;

use App\Models\Logs\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        $logTypes = ['Authentication', 'User Management', 'Application', 'Document', 'Deployment', 'Attendance', 'Payroll', 'System'];
        $actions = ['CREATE', 'UPDATE', 'DELETE', 'VIEW', 'DOWNLOAD', 'UPLOAD'];

        return [
            'user_id' => User::factory(),
            'log_type' => $this->faker->randomElement($logTypes),
            'action' => $this->faker->randomElement($actions),
            'table_name' => $this->faker->randomElement(['users', 'spes_tbl', 'deployment_tbl', 'payroll_tbl']),
            'record_id' => $this->faker->optional()->numberBetween(1, 1000),
            'description' => $this->faker->sentence(),
            'old_values' => $this->faker->optional()->passthrough(['status' => 'Pending']),
            'new_values' => $this->faker->optional()->passthrough(['status' => 'Approved']),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
        ];
    }
}

