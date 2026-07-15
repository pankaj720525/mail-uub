<?php

namespace App\Jobs;

use App\Models\GmailAttachment;
use App\Services\GmailAttachmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class DownloadGmailAttachmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 60;

    protected int $attachmentId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $attachmentId)
    {
        $this->attachmentId = $attachmentId;
    }

    /**
     * Execute the job.
     */
    public function handle(GmailAttachmentService $attachmentService): void
    {
        $attachment = GmailAttachment::find($this->attachmentId);

        if (!$attachment) {
            Log::error("DownloadGmailAttachmentJob: Attachment ID {$this->attachmentId} not found.");
            return;
        }

        if ($attachment->download_status === 'downloaded') {
            Log::info("DownloadGmailAttachmentJob: Attachment ID {$this->attachmentId} already downloaded.");
            return;
        }

        $success = $attachmentService->downloadAttachment($attachment);

        if (!$success) {
            throw new \Exception("GmailAttachmentService returned false for attachment ID {$this->attachmentId}");
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        Log::error("DownloadGmailAttachmentJob failed for attachment ID {$this->attachmentId}: " . $exception->getMessage());
        
        $attachment = GmailAttachment::find($this->attachmentId);
        if ($attachment && $attachment->download_status !== 'downloaded') {
            $attachment->update(['download_status' => 'failed']);
        }
    }
}
