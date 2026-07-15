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
        Schema::create('gmail_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gmail_message_id')->constrained('gmail_messages')->onDelete('cascade');
            $table->string('attachment_id');
            $table->string('filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('storage_path')->nullable();
            $table->string('download_status')->default('pending'); // pending, downloading, downloaded, failed
            $table->timestamps();

            // Unique combination of message and attachment id to prevent duplicates
            $table->unique(['gmail_message_id', 'attachment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gmail_attachments');
    }
};
