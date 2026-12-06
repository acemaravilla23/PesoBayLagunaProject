<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('chat_conversation_tbl', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_conversation_tbl', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('title');
            }
        });

        Schema::table('chat_participant_tbl', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('last_read_message_id');
                $table->index(['user_id', 'archived_at']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('chat_participant_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                $table->dropIndex(['user_id', 'archived_at']);
                $table->dropColumn('archived_at');
            }
        });

        Schema::table('chat_conversation_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('chat_conversation_tbl', 'avatar_path')) {
                $table->dropColumn('avatar_path');
            }
        });
    }
};

