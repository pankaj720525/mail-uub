<?php

namespace App\Console\Commands;

use App\Jobs\DownloadAttachmentsJob;
use App\Models\EmailAttachment;
use Illuminate\Console\Command;

class DownloadPendingAttachmentsCommand extends Command
{
    protected $signature = 'email:download-pending';

    protected $description = 'Dispatch attachment downloads for pending email attachments';

    public function handle(): int
    {
        $allowedExtensions = array_map('strtolower', config('email.allowed_file_types', ['pdf']));

        $attachments = EmailAttachment::query()
            ->where('download_status', 'pending')
            ->whereIn('extension', $allowedExtensions)
            ->pluck('id');

        foreach ($attachments as $attachmentId) {
            DownloadAttachmentsJob::dispatch((int) $attachmentId);
        }

        $this->info("Dispatched {$attachments->count()} attachment download(s).");
        return self::SUCCESS;
    }
}
