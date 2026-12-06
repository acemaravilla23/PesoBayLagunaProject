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
        Schema::create('application_date_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('application_date_id');
            $table->unsignedBigInteger('spes_batch_id');
            $table->string('batch', 10);
            $table->enum('district', ['Local', 'Provincial']);
            $table->date('application_date_from');
            $table->date('application_date_to');
            $table->enum('status', ['Pending', 'Open', 'Closed']);

            $table->timestamps();

            $table->foreign('spes_batch_id')->references('spes_batch_id')->on('spes_batch_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('application_date_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_batch_id']);
        });

        Schema::dropIfExists('application_date_tbl');
    }
};
