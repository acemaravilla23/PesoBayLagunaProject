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
        Schema::create('renewal_folder4_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id('renewal_folder4_id');
            $table->enum('endorsement_renewal', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('application_form', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('coe', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('school_cert', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('1st_sem_regform', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('2nd_sem_regform', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('brgy_indigency', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('1st_sem_cog', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('1st_quarter_cog', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('1st_quarter_coe', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->enum('birth_cert', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('renewal_folder4_tbl');
    }
};
