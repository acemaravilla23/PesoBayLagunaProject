<?php

namespace Database\Factories\General;

use App\Models\General\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        $isRead = $this->faker->boolean(30);

        return [
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(4),
            'message' => $this->faker->paragraph(),
            'type' => $this->faker->randomElement(['Information', 'Warning', 'Error', 'Success', 'System', 'Failed']),
            'is_read' => $isRead,
            'read_at' => $isRead ? $this->faker->dateTimeBetween('-1 week', 'now') : null,
        ];
    }
}

