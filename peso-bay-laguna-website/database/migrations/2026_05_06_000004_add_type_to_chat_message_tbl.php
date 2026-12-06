<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('chat_message_tbl', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_message_tbl', 'type')) {
                $table->enum('type', ['text', 'system'])->default('text')->after('sender_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('chat_message_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('chat_message_tbl', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

