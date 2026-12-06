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
        Schema::create('spes_interview_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('interview_id');
            $table->unsignedBigInteger('applicant_id');
            $table->string('interviewee')->nullable();
            $table->string('interview_batch')->nullable();
            $table->dateTime('interview_schedule')->nullable();
            $table->string('interview_location')->nullable();
            $table->string('interview_building')->nullable();
            $table->string('interview_room')->nullable();
            $table->double('score')->nullable();
            $table->double('out_of')->nullable();
            $table->double('percentage')->nullable();
            $table->enum('results', ['Pending', 'For Interview', 'Passed', 'Failed', 'Ongoing']);
            $table->timestamps();

            $table->foreign('applicant_id')->references('applicant_id')->on('spes_new_applicant_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_interview_tbl', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);
        });

        Schema::dropIfExists('spes_interview_tbl');
    }
};
