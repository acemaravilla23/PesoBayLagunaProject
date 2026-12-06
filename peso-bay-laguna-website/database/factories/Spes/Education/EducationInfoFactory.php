<?php

namespace Database\Factories\Spes\Education;

use App\Models\Spes\Education\EducationInfo;
use App\Models\Spes\Education\ElementaryInfo;
use App\Models\Spes\Education\SecondaryInfo;
use App\Models\Spes\Education\TertiaryInfo;
use App\Models\Spes\Education\TechvocInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationInfoFactory extends Factory
{
    protected $model = EducationInfo::class;

    public function definition(): array
    {
        return [
            'elementary_id' => ElementaryInfo::factory(),
            'secondary_id' => SecondaryInfo::factory(),
            'tertiary_id' => $this->faker->optional(0.6)->passthrough(TertiaryInfo::factory()->create()->tertiary_id),
            'techvoc_id' => $this->faker->optional(0.2)->passthrough(TechvocInfo::factory()->create()->techvoc_id),
        ];
    }
}

