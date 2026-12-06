<?php

namespace Database\Factories\Spes\Deployment;

use App\Models\Spes\Deployment\PayrollPeriod;
use App\Models\Spes\Core\SpesBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

class PayrollPeriodFactory extends Factory
{
    protected $model = PayrollPeriod::class;

    public function definition(): array
    {
        $month = $this->faker->numberBetween(1, 12);
        $year = now()->year;
        $startDate = now()->setYear($year)->setMonth($month)->setDay(1);
        $endDate = now()->setYear($year)->setMonth($month)->setDay(15);

        return [
            'spes_batch_id' => SpesBatch::factory(),
            'period_name' => $this->faker->monthName() . ' 1-15, ' . $year,
            'period_type' => $this->faker->randomElement(['Weekly', 'Bi-Weekly', 'Monthly']),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'cutoff_date' => $endDate->copy()->addDays(3),
            'release_date' => $this->faker->optional()->dateTimeBetween($endDate, $endDate->copy()->addDays(10)),
            'status' => $this->faker->randomElement(['Draft', 'Processing', 'Approved', 'Released']),
        ];
    }
}

