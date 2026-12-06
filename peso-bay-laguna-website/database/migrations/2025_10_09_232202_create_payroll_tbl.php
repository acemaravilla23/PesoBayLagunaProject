<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payroll_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('payroll_id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('spes_id');
            $table->unsignedBigInteger('deployment_id');
            $table->integer('days_worked')->default(0);
            $table->decimal('hours_worked', 8, 2)->default(0.00);
            $table->decimal('hourly_rate', 6, 2)->default(0.00);
            $table->decimal('gross_pay', 10, 2)->default(0.00);
            $table->decimal('late_deductions', 10, 2)->default(0.00);
            $table->decimal('undertime_deductions', 10, 2)->default(0.00);
            $table->decimal('other_deductions', 10, 2)->default(0.00);
            $table->decimal('total_deductions', 10, 2)->default(0.00);
            $table->decimal('net_pay', 10, 2)->default(0.00);
            $table->enum('payment_method', ['Cash', 'Bank Transfer', 'GCash', 'Check'])->default('Cash');
            $table->date('payment_date')->nullable();
            $table->enum('payment_status', ['Pending', 'Paid', 'Failed'])->default('Pending');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('period_id')->references('period_id')->on('payroll_period_tbl')->onDelete('cascade');
            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('deployment_id')->references('deployment_id')->on('deployment_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_tbl', function (Blueprint $table) {
            $table->dropForeign(['period_id']);
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['deployment_id']);
        });

        Schema::dropIfExists('payroll_tbl');
    }
};
