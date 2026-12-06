<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE spes_document_tbl MODIFY document_type ENUM('1st_sem_regform','2nd_sem_regform','1st_sem_cog','brgy_indigency','letter_of_verification') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE spes_document_tbl MODIFY document_type ENUM('1st_sem_regform','2nd_sem_regform','1st_sem_cog','brgy_indigency') NOT NULL");
    }
};

