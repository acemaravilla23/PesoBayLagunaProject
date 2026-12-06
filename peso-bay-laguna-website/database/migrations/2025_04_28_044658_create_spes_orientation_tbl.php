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
        Schema::create('spes_orientation_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('orientation_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->unsignedBigInteger('spes_batch_id');
            $table->enum('district', ['Local', 'Provincial'])->nullable();
            $table->dateTime('orientation_schedule')->nullable();
            $table->string('orientation_location')->nullable();
            $table->string('orientation_building')->nullable();
            $table->string('orientation_room')->nullable();
            $table->enum('results', ['Pending', 'Ongoing', 'Done', 'Archived']);
            $table->timestamps();

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');
            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_orientation_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('spes_orientation_tbl');
    }
};
