<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('folder2_tbl', function (Blueprint $table) {
            if (!Schema::hasColumn('folder2_tbl', 'letter_of_verification')) {
                $table->enum('letter_of_verification', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'])
                    ->default('Not Submitted')
                    ->after('1st_quarter_coe');
            }
        });

        Schema::table('renewal_folder2_tbl', function (Blueprint $table) {
            if (!Schema::hasColumn('renewal_folder2_tbl', 'letter_of_verification')) {
                $table->enum('letter_of_verification', ['Not Submitted', 'Submitted', 'Under Review', 'Incomplete', 'Approved', 'Rejected'])
                    ->default('Not Submitted')
                    ->after('1st_quarter_coe');
            }
        });
    }

    public function down(): void
    {
        Schema::table('folder2_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('folder2_tbl', 'letter_of_verification')) {
                $table->dropColumn('letter_of_verification');
            }
        });

        Schema::table('renewal_folder2_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('renewal_folder2_tbl', 'letter_of_verification')) {
                $table->dropColumn('letter_of_verification');
            }
        });
    }
};

