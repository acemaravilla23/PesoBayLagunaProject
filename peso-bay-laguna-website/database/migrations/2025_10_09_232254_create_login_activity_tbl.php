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
        Schema::create('login_activity_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('login_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('login_status', ['Success', 'Failed', 'Blocked']);
            $table->string('username_attempted', 100);
            $table->string('failure_reason', 255)->nullable();
            $table->string('session_id', 255)->nullable();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->string('device_type', 50)->nullable()->comment('Mobile, Desktop, Tablet');
            $table->string('browser', 50)->nullable();
            $table->string('os_platform', 50)->nullable();
            $table->timestamp('login_time')->useCurrent();
            $table->timestamp('logout_time')->nullable();
            $table->enum('status', ['Active', 'Inactive', 'Archived'])->default('Active');

            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('login_activity_tbl', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::dropIfExists('login_activity_tbl');
    }
};
