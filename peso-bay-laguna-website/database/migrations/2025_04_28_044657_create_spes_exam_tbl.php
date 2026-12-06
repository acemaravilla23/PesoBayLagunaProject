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
        Schema::create('spes_exam_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('exam_id');
            $table->unsignedBigInteger('applicant_id');
            $table->string('examinee')->nullable();
            $table->string('exam_batch')->nullable();
            $table->dateTime('exam_schedule')->nullable();
            $table->string('exam_location')->nullable();
            $table->string('exam_building')->nullable();
            $table->string('exam_room')->nullable();
            $table->double('score')->nullable();
            $table->double('out_of')->nullable();
            $table->double('percentage')->nullable();
            $table->enum('results', ['Pending', 'For Exam', 'Passed', 'Failed', 'Ongoing']);
            $table->timestamps();

            $table->foreign('applicant_id')->references('applicant_id')->on('spes_new_applicant_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_exam_tbl', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);
        });

        Schema::dropIfExists('spes_exam_tbl');
    }
};
