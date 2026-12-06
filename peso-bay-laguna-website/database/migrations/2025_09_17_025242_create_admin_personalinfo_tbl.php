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
        Schema::create('admin_personalinfo_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('admin_info_id');
            $table->unsignedBigInteger ('user_id');
            $table->string('profile_picture')->nullable();
            $table->string('phone')->nullable();
            $table->text('bio')->nullable();
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_personalinfo_tbl', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::dropIfExists('admin_personalinfo_tbl');
    }
};
