<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations
     */
    public function up(): void
    {
        Schema::create('spes_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('spes_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->unsignedBigInteger('spes_batch_id', );
            $table->string('spes_id_no', 30)->unique();
            $table->enum('classification', ['SHS', 'College']);
            $table->enum('district', ['Local', 'Provincial']);
            $table->enum('status', ['Ongoing', 'Completed', 'Paused Renewal', 'Continued Renewal', 'For Verification', 'For Renewal', 'Contract Signing', 'Contract Signed', 'Archived']);
            $table->timestamps();

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spes_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('spes_tbl');
    }
};
