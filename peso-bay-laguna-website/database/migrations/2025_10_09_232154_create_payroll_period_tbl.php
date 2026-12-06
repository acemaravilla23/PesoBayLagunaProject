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
        Schema::create('payroll_period_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('period_id');
            $table->unsignedBigInteger('spes_batch_id');
            $table->string('period_name', 100)->comment('e.g., May 1-15, 2024');
            $table->enum('period_type', ['Weekly', 'Bi-Weekly', 'Monthly'])->default('Bi-Weekly');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('cutoff_date');
            $table->date('release_date')->nullable();
            $table->enum('status', ['Draft', 'Processing', 'Approved', 'Released'])->default('Draft');
            $table->timestamps();

            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_period_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('payroll_period_tbl');
    }
};
