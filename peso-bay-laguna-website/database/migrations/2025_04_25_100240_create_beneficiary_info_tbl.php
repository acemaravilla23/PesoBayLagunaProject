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
        Schema::create('beneficiary_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('beneficiary_id');
            $table->unsignedBigInteger('gsis_id');
            $table->unsignedBigInteger('father_id');
            $table->unsignedBigInteger('mother_id');
            $table->enum('beneficiary_status', ['Living together', 'Solo Parent', 'Separated', 'Senior Citizen', 'Sugar Plantation Worker', 'Indigenous People', 'Displaced Worker', 'Local', 'OFW', 'Rebel Returnee', 'Victims of Armed Conflicts', 'Person with Disability']);

            $table->foreign('father_id')->references('father_id')->on('father_info_tbl')->onDelete('cascade');
            $table->foreign('mother_id')->references('mother_id')->on('mother_info_tbl')->onDelete('cascade');
            $table->foreign('gsis_id')->references('gsis_id')->on('gsis_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('beneficiary_info_tbl', function (Blueprint $table) {
            $table->dropForeign(['father_id']);
            $table->dropForeign(['mother_id']);
            $table->dropForeign(['gsis_id']);
        });

        Schema::dropIfExists('beneficiary_info_tbl');
    }
};
