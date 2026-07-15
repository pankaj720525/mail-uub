<?php

namespace App\Listeners;

use App\Events\AttachmentDownloaded;
use App\Events\DuplicateEmailSkipped;
use App\Events\EmailSyncCompleted;
use App\Events\EmailSyncStarted;
use App\Models\EmailSyncLog;

class WriteSyncLog
{
    public function handle(object $event): void
    {
        if ($event instanceof EmailSyncStarted) {
            $this->log($event->account->id, 'sync_started', 'Synchronization started.');
            return;
        }

        if ($event instanceof EmailSyncCompleted) {
            $this->log(
                $event->account->id,
                'sync_completed',
                'Synchronization completed.',
                [
                    'imported_count' => $event->importedCount,
                    'queued_attachments' => $event->queuedAttachments,
                ]
            );
            return;
        }

        if ($event instanceof DuplicateEmailSkipped) {
            $this->log(
                $event->account->id,
                'duplicate_skipped',
                'Duplicate email skipped.',
                ['provider_message_id' => $event->providerMessageId]
            );
            return;
        }

        if ($event instanceof AttachmentDownloaded) {
            $accountId = $event->attachment->email?->account_id;
            if ($accountId) {
                $this->log(
                    $accountId,
                    'attachment_downloaded',
                    'Attachment downloaded.',
                    ['attachment_id' => $event->attachment->id]
                );
            }
        }
    }

    protected function log(int $accountId, string $event, string $message, array $metadata = []): void
    {
        EmailSyncLog::create([
            'account_id' => $accountId,
            'event' => $event,
            'message' => $message,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
