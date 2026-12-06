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
        Schema::create('renewal_folder1_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('renewal_folder1_id');
            $table->enum('application_form', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('employment_cert', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('school_cert', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('renewal_folder1_tbl');
    }
};
