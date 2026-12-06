<?php

namespace Database\Factories\Logs;

use App\Models\Logs\LoginActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LoginActivityFactory extends Factory
{
    protected $model = LoginActivity::class;

    public function definition(): array
    {
        $loginStatus = $this->faker->randomElement(['Success', 'Failed', 'Blocked']);
        $loggedIn = $loginStatus === 'Success';

        return [
            'user_id' => $loggedIn ? User::factory() : null,
            'login_status' => $loginStatus,
            'username_attempted' => $this->faker->userName(),
            'failure_reason' => !$loggedIn ? $this->faker->randomElement(['Invalid credentials', 'Account blocked', 'Too many attempts']) : null,
            'session_id' => $loggedIn ? $this->faker->uuid() : null,
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'device_type' => $this->faker->randomElement(['Desktop', 'Mobile', 'Tablet']),
            'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Edge', 'Safari']),
            'os_platform' => $this->faker->randomElement(['Windows', 'Linux', 'Mac OS', 'Android', 'iOS']),
            'logout_time' => $loggedIn ? $this->faker->optional()->dateTimeBetween('now', '+8 hours') : null,
        ];
    }
}

