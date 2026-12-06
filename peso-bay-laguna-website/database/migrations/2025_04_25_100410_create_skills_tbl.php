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
        Schema::create('skills_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('skill_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->text('skill')->nullable();

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skills_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
        });

        Schema::dropIfExists('skills_tbl');
    }
};
