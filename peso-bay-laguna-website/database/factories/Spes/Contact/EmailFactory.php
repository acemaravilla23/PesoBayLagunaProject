<?php

namespace Database\Factories\Spes\Contact;

use App\Models\Spes\Contact\Email;
use App\Models\Spes\Core\SpesInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmailFactory extends Factory
{
    protected $model = Email::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'status' => 'Active',
        ];
    }
}

