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
        Schema::create('spes_dtr_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('dtr_id');
            $table->unsignedBigInteger('spes_id');
            $table->unsignedBigInteger('deployment_id');
            $table->integer('day');
            $table->date('date_worked');
            $table->time('time_in_am')->nullable();
            $table->time('time_out_am')->nullable();
            $table->time('time_in_pm')->nullable();
            $table->time('time_out_pm')->nullable();
            $table->decimal('hours_worked', 4, 2)->default(0.00);
            $table->integer('late_minutes')->default(0);
            $table->decimal('undertime_hours', 4, 2)->default(0.00);
            $table->integer('undertime_minutes')->default(0);
            $table->enum('status', ['Present', 'Absent', 'Late', 'Leave', 'Holiday'])->default('Present');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('deployment_id')->references('deployment_id')->on('deployment_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_dtr_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['deployment_id']);
        });

        Schema::dropIfExists('spes_dtr_tbl');
    }
};
