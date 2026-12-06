<?php

namespace Database\Factories\Spes\Contact;

use App\Models\Spes\Contact\Skill;
use App\Models\Spes\Core\SpesInfo;
use Database\Factories\DataHelper;
use Illuminate\Database\Eloquent\Factories\Factory;

class SkillFactory extends Factory
{
    protected $model = Skill::class;

    public function definition(): array
    {
        return [
            'spes_info_id' => SpesInfo::factory(),
            'skill' => $this->faker->randomElement(DataHelper::$skills),
        ];
    }
}

