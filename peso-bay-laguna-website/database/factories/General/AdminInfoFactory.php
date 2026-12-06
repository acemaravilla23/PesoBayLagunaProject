<?php

namespace Database\Factories\General;

use App\Models\General\AdminInfo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdminInfoFactory extends Factory
{
    protected $model = AdminInfo::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'profile_picture' => null,
            'phone' => '09' . $this->faker->numerify('#########'),
            'bio' => $this->faker->optional()->sentence(),
            'department' => $this->faker->randomElement([
                'Human Resources',
                'Finance',
                'Operations',
                'Public Relations',
                'Admin'
            ]),
            'position' => $this->faker->randomElement([
                'PESO Manager',
                'SPES Coordinator',
                'Administrative Officer',
                'HR Officer',
                'Staff'
            ]),
        ];
    }
}

