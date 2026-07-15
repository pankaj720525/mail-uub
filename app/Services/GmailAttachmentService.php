<?php

namespace App\Services;

use App\Models\GmailAttachment;
use App\Models\GmailMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GmailAttachmentService
{
    protected GmailService $gmailService;

    public function __construct(GmailService $gmailService)
    {
        $this->gmailService = $gmailService;
    }

    /**
     * Download and save an attachment.
     */
    public function downloadAttachment(GmailAttachment $attachment): bool
    {
        // Prevent duplicate downloads or concurrent executions
        if ($attachment->download_status === 'downloaded') {
            Log::info("Attachment already downloaded: " . $attachment->filename);
            return true;
        }

        $message = $attachment->message;
        if (!$message) {
            Log::error("Message not found for attachment: " . $attachment->id);
            $attachment->update(['download_status' => 'failed']);
            return false;
        }

        $account = $message->gmailAccount;
        if (!$account) {
            Log::error("GmailAccount not found for message: " . $message->id);
            $attachment->update(['download_status' => 'failed']);
            return false;
        }

        // Set service account context
        $this->gmailService->setAccount($account);

        try {
            $attachment->update(['download_status' => 'downloading']);

            // Validate extension and MIME type
            $this->validateAttachment($attachment->filename, $attachment->mime_type);

            // Download raw content
            $content = $this->gmailService->getAttachmentContent($message->gmail_message_id, $attachment->attachment_id);

            if (empty($content)) {
                throw new \Exception("Attachment content is empty or corrupted.");
            }

            // Save to Storage
            $disk = config('gmail.storage_disk', 'local');
            $year = date('Y');
            $month = date('m');
            
            $extension = strtolower(pathinfo($attachment->filename, PATHINFO_EXTENSION));
            $baseName = pathinfo($attachment->filename, PATHINFO_FILENAME);
            $uniqueFilename = Str::slug($baseName) . '_' . Str::random(10) . '.' . $extension;
            
            $storagePath = "gmail/{$year}/{$month}/{$uniqueFilename}";

            Storage::disk($disk)->put($storagePath, $content);

            // Update database record
            $attachment->update([
                'storage_path' => $storagePath,
                'download_status' => 'downloaded',
            ]);

            Log::info("Successfully downloaded attachment: {$attachment->filename} to {$storagePath}");
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to download attachment ID {$attachment->id}: " . $e->getMessage());
            
            $attachment->update(['download_status' => 'failed']);
            return false;
        }
    }

    /**
     * Validate the file type and MIME type against the whitelist.
     */
    protected function validateAttachment(string $filename, string $mimeType): void
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExtensions = config('gmail.allowed_file_types', ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp']);

        if (!in_array($extension, $allowedExtensions)) {
            throw new \Exception("File extension '.{$extension}' is not allowed.");
        }

        // Map allowed extensions to standard MIME types for extra validation
        $mimeMap = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg', 'image/jpg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/jpg', 'image/pjpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ];

        $expectedMimes = $mimeMap[$extension] ?? [];
        if (!in_array(strtolower($mimeType), $expectedMimes)) {
            // Log a warning but allow if it's generally an image/pdf, but block suspicious types
            if (Str::startsWith($mimeType, 'image/') && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                Log::warning("MIME type '{$mimeType}' variance allowed for image extension '{$extension}'");
            } else {
                throw new \Exception("MIME type '{$mimeType}' is invalid for extension '.{$extension}'.");
            }
        }
    }
}
