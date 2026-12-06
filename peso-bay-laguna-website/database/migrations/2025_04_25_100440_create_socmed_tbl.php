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
        Schema::create('socmed_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('socmed_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->string('socmed', 100);
            $table->string('socmed_name', 100);
            $table->enum('status', ['Active', 'Deactivated']);

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('socmed_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
        });

        Schema::dropIfExists('socmed_tbl');
    }
};
