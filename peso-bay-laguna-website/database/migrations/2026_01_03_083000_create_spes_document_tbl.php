<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spes_document_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_document_id');

            $table->unsignedBigInteger('spes_batch_id')->nullable();
            $table->unsignedBigInteger('spes_id')->nullable();
            $table->unsignedBigInteger('applicant_id')->nullable();
            $table->unsignedBigInteger('availment_id')->nullable();
            $table->unsignedBigInteger('school_id')->nullable();

            $table->enum('document_type', [
                '1st_sem_regform',
                '2nd_sem_regform',
                '1st_sem_cog',
                'brgy_indigency',
                'letter_of_verification'
            ]);

            $table->string('captured_document')->nullable();
            $table->string('processed_document')->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();

            $table->enum('status', [
                'Pending',
                'Uploaded',
                'Processing',
                'For Verification',
                'Need Manual Review',
                'Archived'
            ]);

            $table->enum('results', [
                'Pending',
                'High Confidence',
                'Medium Confidence',
                'Low Confidence',
                'Rejected'
            ])->default('Pending');

            $table->enum('school_verification_status', [
                'Pending',
                'Verified',
                'Rejected'
            ])->default('Pending');

            $table->text('reason');

            $table->unsignedBigInteger('verified_by_id')->nullable();

            $table->timestamp('school_verified_at')->nullable();
            $table->text('school_verification_remarks')->nullable();

            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            $table->foreign('spes_batch_id')
                ->references('spes_batch_id')
                ->on('spes_batch_tbl')
                ->onDelete('cascade');

            $table->foreign('applicant_id')
                ->references('applicant_id')
                ->on('spes_new_applicant_tbl')
                ->onDelete('cascade');

            $table->foreign('spes_id')
                ->references('spes_id')
                ->on('spes_tbl')
                ->onDelete('cascade');

            $table->foreign('availment_id')
                ->references('availment_id')
                ->on('spes_availment_tbl')
                ->onDelete('cascade');

        });
    }

    public function down(): void
    {
        Schema::table('spes_document_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['applicant_id']);
            $table->dropForeign(['availment_id']);
        });
        Schema::dropIfExists('spes_document_tbl');
    }
};

