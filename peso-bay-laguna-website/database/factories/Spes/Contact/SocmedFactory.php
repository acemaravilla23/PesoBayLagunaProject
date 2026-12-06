<?php

namespace Database\Factories\Spes\Contact;

use App\Models\Spes\Contact\Socmed;
use App\Models\Spes\Core\SpesInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class SocmedFactory extends Factory
{
    protected $model = Socmed::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'socmed' => 'Facebook',
            'socmed_name' => $this->faker->name(),
            'status' => 'Active',
        ];
    }
}

