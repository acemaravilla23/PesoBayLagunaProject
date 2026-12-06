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
        Schema::create('spes_availment_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('availment_id');
            $table->unsignedBigInteger('spes_id');
            $table->enum('classification', ['SHS', 'College']);
            $table->unsignedBigInteger('1st_availment_id');
            $table->enum('1st_availment_status', ['Ongoing', 'For Renewal', 'Completed', 'Archived']);
            $table->unsignedBigInteger('2nd_availment_id')->nullable();
            $table->enum('2nd_availment_status', ['Ongoing', 'For Renewal', 'Completed', 'Archived'])->nullable();
            $table->unsignedBigInteger('3rd_availment_id')->nullable();
            $table->enum('3rd_availment_status', ['Ongoing', 'For Renewal', 'Completed', 'Archived'])->nullable();
            $table->unsignedBigInteger('4th_availment_id')->nullable();
            $table->enum('4th_availment_status', ['Ongoing', 'For Renewal', 'Completed', 'Archived'])->nullable();
            $table->enum('status', ['Ongoing', 'For Renewal', 'Completed', 'Archived']);
            $table->timestamps();

            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('1st_availment_id')->references('1st_availment_id')->on('1st_availment_tbl')->onDelete('cascade');
            $table->foreign('2nd_availment_id')->references('2nd_availment_id')->on('2nd_availment_tbl')->onDelete('cascade');
            $table->foreign('3rd_availment_id')->references('3rd_availment_id')->on('3rd_availment_tbl')->onDelete('cascade');
            $table->foreign('4th_availment_id')->references('4th_availment_id')->on('4th_availment_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_availment_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['1st_availment_id']);
            $table->dropForeign(['2nd_availment_id']);
            $table->dropForeign(['3rd_availment_id']);
            $table->dropForeign(['4th_availment_id']);
        });
        Schema::dropIfExists('spes_availment_tbl');
    }
};
