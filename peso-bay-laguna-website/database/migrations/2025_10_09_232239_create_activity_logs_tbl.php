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
        Schema::create('activity_logs_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('log_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('log_type', ['Authentication', 'User Management', 'Application', 'Document', 'Deployment', 'Attendance', 'Payroll', 'System']);
            $table->string('action', 100)->comment('CREATE, UPDATE, DELETE, VIEW, etc.');
            $table->string('table_name', 50)->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->enum('status', ['Active', 'Inactive', 'Archived'])->default('Active');
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs_tbl', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::dropIfExists('activity_logs_tbl');
    }
};
