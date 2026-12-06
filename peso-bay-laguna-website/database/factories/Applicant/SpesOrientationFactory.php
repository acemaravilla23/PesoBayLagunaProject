<?php

namespace Database\Factories\Applicant;

use App\Models\Applicant\SpesOrientation;
use App\Models\Spes\Core\SpesInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesOrientationFactory extends Factory
{
    protected $model = SpesOrientation::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'district' => $this->faker->randomElement(['Local', 'Provincial']),
            'orientation_schedule' => $this->faker->dateTimeBetween('+1 week', '+1 month'),
            'orientation_location' => 'Municipal Hall of Bay, Laguna',
            'orientation_building' => 'Main Building',
            'orientation_room' => 'Function Hall',
            'results' => $this->faker->randomElement(['Pending', 'Ongoing', 'Done', 'Archived']),
        ];
    }
}

