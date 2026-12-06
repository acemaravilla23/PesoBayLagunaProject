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
        Schema::create('spes_new_applicant_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('applicant_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->enum( 'requirement_status', ['Pending', 'Complete', 'Incomplete']);
            $table->enum('exam_status', ['Pending', 'Ongoing', 'Done', 'Passed', 'Failed']);
            $table->enum('interview_status', ['Pending', 'Ongoing', 'Done', 'Passed', 'Failed']);
            $table->enum('classification', ['SHS', 'College']);
            $table->unsignedBigInteger('spes_batch_id');
            $table->string('batch', 10);
            $table->enum('district', ['Local', 'Provincial']);
            $table->enum('status', ['Pending', 'For Interview', 'Scheduled Interview', 'For Examination', 'Scheduled Examination', 'For Verification', 'Contract Signing', 'Approved', 'Rejected', 'Archived']);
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
        Schema::table('spes_new_applicant_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('spes_new_applicant_tbl');
    }
};
