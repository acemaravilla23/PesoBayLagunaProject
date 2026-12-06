<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spes_batch_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_batch_id');
            $table->string('spes_batch');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['Ongoing', 'Completed'])->default('Ongoing');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spes_batch_tbl');
    }
};
