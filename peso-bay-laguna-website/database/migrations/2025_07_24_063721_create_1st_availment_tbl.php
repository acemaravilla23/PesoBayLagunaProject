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
        Schema::create('1st_availment_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('1st_availment_id');
            $table->unsignedBigInteger('spes_id');
            $table->unsignedBigInteger('spes_batch_id');
            $table->date('avail_from')->nullable();
            $table->date('avail_to')->nullable();
            $table->enum('status', ['Ongoing', 'For Renewal', 'Completed', 'Archived']);
            $table->timestamps();

            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('1st_availment_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('1st_availment_tbl');
    }
};
