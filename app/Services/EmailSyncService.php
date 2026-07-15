<?php

namespace App\Services;

use App\Events\DuplicateEmailSkipped;
use App\Events\EmailSyncCompleted;
use App\Events\EmailSyncStarted;
use App\Jobs\DownloadAttachmentsJob;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use App\Repositories\Contracts\EmailRepositoryInterface;
use Illuminate\Support\Facades\Log;

class EmailSyncService
{
    public function __construct(
        protected EmailProviderManager $providerManager,
        protected EmailRepositoryInterface $emails
    ) {
    }

    public function syncAccount(EmailAccount $account, array $filters = []): array
    {
        event(new EmailSyncStarted($account));

        $provider = $this->providerManager->provider($account->provider);
        $messages = $provider->syncEmails($account, $filters);

        $imported = 0;
        $queued = 0;
        $backfilled = 0;

        foreach ($messages as $messageData) {
            $providerMessageId = $messageData['provider_message_id'] ?? null;
            if (!$providerMessageId) {
                continue;
            }

            $existing = $this->emails->findByProviderMessageId($providerMessageId);
            if ($existing) {
                $created = $this->backfillMissingAttachments($existing, $messageData['attachments'] ?? []);
                if ($created === 0) {
                    event(new DuplicateEmailSkipped($account, $providerMessageId));
                    continue;
                }

                $backfilled += $created;
                $queued += $this->queueAllowedAttachments($existing);
                continue;
            }

            $email = $this->emails->createEmailWithAttachments($account, $messageData);
            $imported++;
            $queued += $this->queueAllowedAttachments($email);
        }

        $account->update([
            'last_sync_at' => now(),
            'status' => 'connected',
        ]);

        event(new EmailSyncCompleted($account, $imported, $queued));
        Log::info("Email sync completed for account {$account->id}", [
            'imported' => $imported,
            'backfilled_attachments' => $backfilled,
            'queued_attachments' => $queued,
        ]);

        return [
            'imported' => $imported,
            'backfilled_attachments' => $backfilled,
            'queued_attachments' => $queued,
        ];
    }

    /**
     * Add attachment rows for emails that were previously synced without metadata.
     */
    protected function backfillMissingAttachments(Email $email, array $attachments): int
    {
        if (empty($attachments)) {
            return 0;
        }

        $created = 0;
        foreach ($attachments as $attachmentData) {
            $providerAttachmentId = $attachmentData['provider_attachment_id'] ?? null;
            if (!$providerAttachmentId) {
                continue;
            }

            $exists = EmailAttachment::query()
                ->where('email_id', $email->id)
                ->where('provider_attachment_id', $providerAttachmentId)
                ->exists();

            if ($exists) {
                continue;
            }

            EmailAttachment::create([
                'email_id' => $email->id,
                'provider_attachment_id' => $providerAttachmentId,
                'filename' => $attachmentData['filename'],
                'original_filename' => $attachmentData['original_filename'] ?? $attachmentData['filename'],
                'mime_type' => $attachmentData['mime_type'] ?? null,
                'extension' => $attachmentData['extension']
                    ?? strtolower(pathinfo($attachmentData['filename'], PATHINFO_EXTENSION)),
                'size' => $attachmentData['size'] ?? 0,
                'download_status' => $attachmentData['download_status'] ?? 'pending',
            ]);

            $created++;
        }

        if ($created > 0) {
            $email->update(['has_attachment' => true]);
        }

        return $created;
    }

    protected function queueAllowedAttachments(Email $email): int
    {
        $email->loadMissing('attachments');
        $queued = 0;

        foreach ($email->attachments as $attachment) {
            if ($attachment->download_status !== 'pending') {
                continue;
            }

            if (!$this->isAllowed($attachment->extension)) {
                continue;
            }

            DownloadAttachmentsJob::dispatch($attachment->id);
            $queued++;
        }

        return $queued;
    }

    protected function isAllowed(?string $extension): bool
    {
        $allowed = config('email.allowed_file_types', ['pdf']);
        return in_array(strtolower((string) $extension), $allowed, true);
    }
}
