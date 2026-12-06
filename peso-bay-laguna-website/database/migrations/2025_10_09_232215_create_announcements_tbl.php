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
        Schema::create('announcements_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('announcement_id');
            $table->string('title', 255);
            $table->text('content');
            $table->enum('announcement_type', ['General', 'Urgent', 'Event', 'Application', 'Orientation', 'Deployment', 'Payroll'])->default('General');
            $table->enum('target_audience', ['All', 'Applicants', 'SPES', 'Staff'])->default('All');
            $table->unsignedBigInteger('spes_batch_id')->nullable();
            $table->enum('district', ['All', 'Local', 'Provincial'])->default('All');
            $table->enum('priority', ['Low', 'Normal', 'High', 'Critical'])->default('Normal');
            $table->dateTime('publish_date');
            $table->dateTime('expiry_date')->nullable();
            $table->boolean('is_published')->default(0);
            $table->unsignedBigInteger('created_by');
            $table->enum('status', ['Published', 'Unpublished', 'Archived'])->default('Published');
            $table->timestamps();

            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('set null');
            $table->foreign('created_by')->references('user_id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_batch_id']);
            $table->dropForeign(['created_by']);
        });

        Schema::dropIfExists('announcements_tbl');
    }
};
