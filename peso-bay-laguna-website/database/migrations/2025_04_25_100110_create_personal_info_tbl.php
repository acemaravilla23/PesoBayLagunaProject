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
        Schema::create('personal_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('personal_id');
            $table->string('profile_pic')->nullable();
            $table->string('firstname', 100);
            $table->string('middle', 100)->nullable();
            $table->string('lastname', 100);
            $table->enum('suffix', ['Jr', 'Sr', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'])->nullable();
            $table->enum('sex', ['Male', 'Female']);
            $table->date('birthdate');
            $table->string('birthplace', 100)->default( 'Bay Laguna');
            $table->integer('age');
            $table->string('citizenship')->default('Filipino');
            $table->enum('civil_status', ['Single', 'Married', 'Widowed', 'Separated']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        Schema::dropIfExists('personal_info_tbl');
    }
};
