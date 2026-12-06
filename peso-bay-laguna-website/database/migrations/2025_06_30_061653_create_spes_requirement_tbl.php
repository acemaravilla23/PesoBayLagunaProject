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
        Schema::create('spes_requirement_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_requirement_id');
            $table->unsignedBigInteger('applicant_id');
            $table->unsignedBigInteger('folder1_id');
            $table->enum('folder1_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('folder2_id');
            $table->enum('folder2_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('folder3_id');
            $table->enum('folder3_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('folder4_id');
            $table->enum('folder4_status', ['Incomplete', 'Complete']);
            $table->dateTime('due_date');
            $table->timestamps();

            $table->foreign('applicant_id')->references('applicant_id')->on('spes_new_applicant_tbl')->onDelete('cascade');
            $table->foreign('folder1_id')->references('folder1_id')->on('folder1_tbl')->onDelete('cascade');
            $table->foreign('folder2_id')->references('folder2_id')->on('folder2_tbl')->onDelete('cascade');
            $table->foreign('folder3_id')->references('folder3_id')->on('folder3_tbl')->onDelete('cascade');
            $table->foreign('folder4_id')->references('folder4_id')->on('folder4_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_requirement_tbl', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);
            $table->dropForeign(['folder1_id']);
            $table->dropForeign(['folder2_id']);
            $table->dropForeign(['folder3_id']);
            $table->dropForeign(['folder4_id']);
        });
        Schema::dropIfExists('spes_requirement_tbl');
    }
};
