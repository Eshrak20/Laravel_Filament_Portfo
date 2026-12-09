<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_settings', function (Blueprint $t) {
            $t->id();
            $t->text('credentials');
        });
        Schema::create('visitor_chats', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('token_hash', 64);
            $t->boolean('human')->default(false);
        });
        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('chat_id')->constrained('visitor_chats')->cascadeOnDelete();
            $t->string('sender');
            $t->text('text');
            $t->string('notification')->nullable()->unique();
            $t->timestamp('created_at');
            $t->index(['chat_id', 'id']);
        });
        Schema::create('chat_updates', fn (Blueprint $t) => $t->string('key')->primary());
    }

    public function down(): void
    {
        foreach (['chat_updates', 'chat_messages', 'visitor_chats', 'telegram_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
