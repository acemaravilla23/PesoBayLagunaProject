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
        Schema::create('peso_logbook_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('logbook_id');
            $table->date('log_date');
            $table->time('log_time');
            $table->enum('visitor_type', ['Walk-in Applicant', 'SPES Student', 'Partner Organization', 'Government Official', 'General Public', 'Other']);
            $table->string('visitor_name', 150);
            $table->string('contact_number', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('organization', 200)->nullable();
            $table->enum('purpose', ['Application Inquiry', 'Document Submission', 'Follow-up', 'Interview', 'Examination', 'Orientation', 'Complaint', 'Partnership Inquiry', 'Other', 'Registration']);
            $table->text('purpose_details')->nullable();
            $table->time('time_in');
            $table->time('time_out')->nullable();
            $table->unsignedBigInteger('attended_by')->nullable();
            $table->text('action_taken')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', ['Active', 'Inactive', 'Archived'])->default('Active');
            $table->timestamps();

            $table->foreign('attended_by')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peso_logbook_tbl', function (Blueprint $table) {
            $table->dropForeign(['attended_by']);
        });

        Schema::dropIfExists('peso_logbook_tbl');
    }
};
