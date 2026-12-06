<?php

namespace Database\Factories\Applicant\Renewal;

use App\Models\Applicant\Renewal\RenewalDate;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class RenewalDateFactory extends Factory
{
    protected $model = RenewalDate::class;

    public function definition(): array
    {
        $district = $this->faker->randomElement(['Local', 'Provincial']);
        $batch = $district === 'Local' ? 'A' : 'B';

        return [
            'spes_batch_id' => SpesBatch::factory(),
            'batch' => $batch,
            'district' => $district,
            'renewal_date_from' => now()->setMonth(2)->setDay(1),
            'renewal_date_to' => now()->setMonth(2)->setDay(28),
            'status' => $this->faker->randomElement(['Open', 'Closed']),
        ];
    }
}

