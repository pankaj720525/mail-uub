<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_id')->constrained('emails')->onDelete('cascade');
            $table->string('provider_attachment_id')->nullable();
            $table->string('filename');
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('extension')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('storage_path')->nullable();
            $table->string('download_status')->default('pending');
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();

            $table->unique(['email_id', 'provider_attachment_id']);
            $table->index(['download_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_attachments');
    }
};
