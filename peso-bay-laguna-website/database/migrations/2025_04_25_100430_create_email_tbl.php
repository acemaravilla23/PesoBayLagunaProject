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
        Schema::create('email_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('email_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->string('email', 100);
            $table->timestamp('email_verified_at');
            $table->enum('status', ['Active', 'Deactivated']);

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_tbl', function(Blueprint $table){
            $table->dropForeign(['spes_info_id']);
        });

        Schema::dropIfExists('email_tbl');
    }
};
