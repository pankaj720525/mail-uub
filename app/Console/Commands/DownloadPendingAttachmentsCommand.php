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
        $attachments = EmailAttachment::query()
            ->where('download_status', 'pending')
            ->pluck('id');

        foreach ($attachments as $attachmentId) {
            DownloadAttachmentsJob::dispatch((int) $attachmentId);
        }

        $this->info("Dispatched {$attachments->count()} attachment download(s).");
        return self::SUCCESS;
    }
}
