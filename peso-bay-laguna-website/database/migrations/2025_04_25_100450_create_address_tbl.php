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
        Schema::create('address_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('address_id');
            $table->unsignedBigInteger('spes_info_id');
            $table->enum('address_type', ['Permanent', 'Present', 'Inactive'])->default('Present');
            $table->string('house_no', 100);
            $table->string('barangay', 100);
            $table->string('municipality', 100)->default('Bay');
            $table->string('province', 100)->default('Laguna');
            $table->string('postal_code', 100)->default('4033');
            $table->string('region', 100)->default('Region IV-A');
            $table->string('country', 100)->default('Philippines');

            $table->foreign('spes_info_id')->references('spes_info_id')->on('spes_info_tbl')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('address_tbl', function (Blueprint $table) {
            $table->dropForeign(['spes_info_id']);
        });
        Schema::dropIfExists('address_tbl');
    }
};
