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
        Schema::create('gsis_tbl', function (Blueprint $table) {
            $table->id('gsis_id');
            $table->string('firstname', 100);
            $table->string('middle', 100)->nullable();
            $table->string('lastname', 100);
            $table->enum('suffix', ['None', 'Jr', 'Sr', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'])->nullable();
            $table->enum('relationship', ['Father', 'Mother', 'Grandfather', 'Grandmother', 'Brother', 'Sister', 'Friend', 'Colleague', 'Spouse', 'Partner']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gsis_tbl');
    }
};
