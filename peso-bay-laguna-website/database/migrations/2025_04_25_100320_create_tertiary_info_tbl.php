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
        Schema::create('tertiary_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('tertiary_id');
            $table->string('school', 200)->nullable();
            $table->string('degree', 100)->nullable();
            $table->string('year_lvl', 20)->nullable();
            $table->string('date_attended')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tertiary_info_tbl');
    }
};
