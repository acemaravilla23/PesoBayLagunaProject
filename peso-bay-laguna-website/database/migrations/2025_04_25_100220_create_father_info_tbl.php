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
        Schema::create('father_info_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('father_id');
            $table->string('firstname', 100);
            $table->string('middle', 100)->nullable();
            $table->string('lastname', 100);
            $table->enum('suffix', ['None', 'Jr', 'Sr', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'])->nullable();
            $table->string('contact', 15);
            $table->string('occupation', 100);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('father_info_tbl');
    }
};
