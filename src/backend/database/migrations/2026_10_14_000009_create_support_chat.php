<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 10)->default('bot');
            $table->string('status', 10)->default('open')->index();
            $table->boolean('staff_unread')->default(false);
            $table->boolean('user_unread')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'status']);
        });
        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->string('sender', 10);
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_threads');
    }
};
