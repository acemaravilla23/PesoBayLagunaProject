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
        Schema::create('education_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('education_id');
            $table->unsignedBigInteger('elementary_id');
            $table->unsignedBigInteger('secondary_id');
            $table->unsignedBigInteger('tertiary_id')->nullable();
            $table->unsignedBigInteger('techvoc_id')->nullable();

            $table->foreign('elementary_id')->references('elementary_id')->on('elementary_info_tbl')->onDelete('cascade');
            $table->foreign('secondary_id')->references('secondary_id')->on('secondary_info_tbl')->onDelete('cascade');
            $table->foreign('tertiary_id')->references('tertiary_id')->on('tertiary_info_tbl')->onDelete('cascade');
            $table->foreign('techvoc_id')->references('techvoc_id')->on('techvoc_info_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('education_info_tbl', function (Blueprint $table) {
            $table->dropForeign(['elementary_id']);
            $table->dropForeign(['secondary_id']);
            $table->dropForeign(['tertiary_id']);
            $table->dropForeign(['techvoc_id']);
        });

        Schema::dropIfExists('education_info_tbl');
    }
};
