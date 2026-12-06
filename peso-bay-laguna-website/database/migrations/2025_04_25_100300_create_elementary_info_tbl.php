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
        Schema::create('elementary_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('elementary_id');
            $table->string('school', 200);
            $table->string('degree', 100);
            $table->string('year_lvl', 20);
            $table->string('date_attended');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('elementary_info_tbl');
    }
};
