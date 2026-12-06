<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chat_conversation_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('conversation_id');
            $table->enum('type', ['direct', 'group'])->default('direct');
            $table->string('title')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('created_by_user_id')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('chat_participant_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('participant_id');
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->foreign('conversation_id')->references('conversation_id')->on('chat_conversation_tbl')->cascadeOnDelete();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
        });

        Schema::create('chat_message_tbl', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('message_id');
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_user_id');
            $table->text('body');
            $table->timestamps();

            $table->foreign('conversation_id')->references('conversation_id')->on('chat_conversation_tbl')->cascadeOnDelete();
            $table->foreign('sender_user_id')->references('user_id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chat_message_tbl', function (Blueprint $table) {
            $table->dropForeign(['conversation_id']);
            $table->dropForeign(['sender_user_id']);
        });
        Schema::dropIfExists('chat_message_tbl');

        Schema::table('chat_participant_tbl', function (Blueprint $table) {
            $table->dropForeign(['conversation_id']);
            $table->dropForeign(['user_id']);
        });
        Schema::dropIfExists('chat_participant_tbl');

        Schema::table('chat_conversation_tbl', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
        });
        Schema::dropIfExists('chat_conversation_tbl');
    }
};

