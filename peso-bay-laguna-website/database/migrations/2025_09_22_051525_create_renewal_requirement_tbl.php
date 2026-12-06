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
        Schema::create('renewal_requirement_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_requirement_id');
            $table->unsignedBigInteger('spes_id');
            $table->unsignedBigInteger('renewal_folder1_id');
            $table->enum('renewal_folder1_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('renewal_folder2_id');
            $table->enum('renewal_folder2_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('renewal_folder3_id');
            $table->enum('renewal_folder3_status', ['Incomplete', 'Complete']);
            $table->unsignedBigInteger('renewal_folder4_id');
            $table->enum('renewal_folder4_status', ['Incomplete', 'Complete']);
            $table->dateTime('due_date');
            $table->timestamps();

            $table->foreign('spes_id')->references('spes_id')->on('spes_tbl')->onDelete('cascade');
            $table->foreign('renewal_folder1_id')->references('renewal_folder1_id')->on('renewal_folder1_tbl')->onDelete('cascade');
            $table->foreign('renewal_folder2_id')->references('renewal_folder2_id')->on('renewal_folder2_tbl')->onDelete('cascade');
            $table->foreign('renewal_folder3_id')->references('renewal_folder3_id')->on('renewal_folder3_tbl')->onDelete('cascade');
            $table->foreign('renewal_folder4_id')->references('renewal_folder4_id')->on('renewal_folder4_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('renewal_requirement_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_id']);
            $table->dropForeign(['renewal_folder1_id']);
            $table->dropForeign(['renewal_folder2_id']);
            $table->dropForeign(['renewal_folder3_id']);
            $table->dropForeign(['renewal_folder4_id']);
        });
        Schema::dropIfExists('renewal_requirement_tbl');
    }
};
