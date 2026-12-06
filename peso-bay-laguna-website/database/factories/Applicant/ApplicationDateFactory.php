<?php

namespace Database\Factories\Applicant;

use App\Models\Applicant\ApplicationDate;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationDateFactory extends Factory
{
    protected $model = ApplicationDate::class;

    public function definition(): array
    {
        $district = $this->faker->randomElement(['Local', 'Provincial']);
        $batch = $district === 'Local' ? 'A' : 'B';

        return [
            'spes_batch_id' => SpesBatch::factory(),
            'batch' => $batch,
            'district' => $district,
            'application_date_from' => now()->setMonth(3)->setDay(1),
            'application_date_to' => now()->setMonth(3)->setDay(31),
            'status' => $this->faker->randomElement(['Open', 'Closed']),
        ];
    }
}

