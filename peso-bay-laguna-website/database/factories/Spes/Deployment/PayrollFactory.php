<?php

namespace Database\Factories\Spes\Deployment;

use App\Models\Spes\Deployment\Payroll;
use App\Models\Spes\Deployment\PayrollPeriod;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Deployment\Deployment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PayrollFactory extends Factory
{
    protected $model = Payroll::class;

    public function definition(): array
    {
        $daysWorked = $this->faker->numberBetween(10, 22);
        $hoursWorked = $daysWorked * $this->faker->randomFloat(2, 6, 8);
        $hourlyRate = 90.00; // Minimum wage for Region IV-A
        $grossPay = $hoursWorked * $hourlyRate;
        $lateDeductions = $this->faker->randomFloat(2, 0, 500);
        $undertimeDeductions = $this->faker->randomFloat(2, 0, 300);
        $otherDeductions = $this->faker->randomFloat(2, 0, 100);
        $totalDeductions = $lateDeductions + $undertimeDeductions + $otherDeductions;
        $netPay = $grossPay - $totalDeductions;

        return [
            'period_id' => PayrollPeriod::factory(),
            'spes_id' => Spes::factory(),
            'deployment_id' => Deployment::factory(),
            'days_worked' => $daysWorked,
            'hours_worked' => $hoursWorked,
            'hourly_rate' => $hourlyRate,
            'gross_pay' => $grossPay,
            'late_deductions' => $lateDeductions,
            'undertime_deductions' => $undertimeDeductions,
            'other_deductions' => $otherDeductions,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
            'payment_method' => $this->faker->randomElement(['Cash', 'Bank Transfer', 'GCash', 'Check']),
            'bank_name' => $this->faker->optional()->randomElement(['BDO', 'BPI', 'Metrobank', 'Landbank']),
            'account_number' => $this->faker->optional()->numerify('##########'),
            'payment_date' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
            'payment_status' => $this->faker->randomElement(['Pending', 'Paid', 'Failed']),
            'remarks' => $this->faker->optional()->sentence(),
        ];
    }
}

