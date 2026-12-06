<?php

namespace Database\Factories\Spes\Core;

use App\Models\Spes\Core\Spes;
use App\Models\User;
use App\Models\Spes\Core\SpesInfo;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpesFactory extends Factory
{
    protected $model = Spes::class;

    protected static $counter = 116400;

    public function definition(): array
    {
        $classification = $this->faker->randomElement(['SHS', 'College']);

        return [
            'user_id' => User::factory(),
            'spes_info_id' => SpesInfo::factory(),
            'spes_batch_id' => SpesBatch::factory(),
            'spes_id_no' => 'PGL-SPES-' . str_pad(self::$counter++, 6, '0', STR_PAD_LEFT),
            'classification' => $classification,
            'district' => $this->faker->randomElement(['Local', 'Provincial']),
            'status' => $this->faker->randomElement(['Ongoing', 'Completed', 'For Renewal', 'Archived']),
        ];
    }
}

