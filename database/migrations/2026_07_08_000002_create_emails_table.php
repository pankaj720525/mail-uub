<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('email_accounts')->onDelete('cascade');
            $table->string('provider_message_id')->unique();
            $table->string('internet_message_id')->nullable();
            $table->string('thread_id')->nullable();
            $table->string('subject')->nullable();
            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->text('body_preview')->nullable();
            $table->boolean('has_attachment')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
};
