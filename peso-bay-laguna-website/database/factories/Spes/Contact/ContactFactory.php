<?php

namespace Database\Factories\Spes\Contact;

use App\Models\Spes\Contact\Contact;
use App\Models\Spes\Core\SpesInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'phone' => DataHelper::randomPhone(),
            'status' => $this->faker->randomElement(['Active', 'Deactivated']),
        ];
    }
}

