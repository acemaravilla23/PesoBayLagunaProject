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
        Schema::create('spes_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_info_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('personal_id');
            $table->unsignedBigInteger('beneficiary_id');
            $table->unsignedBigInteger('education_id');
            $table->enum('student_type', ['Student', 'ALS Student', 'Out of School'])->default('Student');
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->foreign('personal_id')->references('personal_id')->on('personal_info_tbl')->onDelete('cascade');
            $table->foreign('beneficiary_id')->references('beneficiary_id')->on('beneficiary_info_tbl')->onDelete('cascade');
            $table->foreign('education_id')->references('education_id')->on('education_info_tbl')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_info_tbl', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['personal_id']);
            $table->dropForeign(['beneficiary_id']);
            $table->dropForeign(['education_id']);
        });

        Schema::dropIfExists('spes_info_tbl');
    }
};
