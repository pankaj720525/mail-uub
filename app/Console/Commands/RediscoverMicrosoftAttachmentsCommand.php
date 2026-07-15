<?php

namespace App\Console\Commands;

use App\Jobs\DownloadAttachmentsJob;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use App\Services\Providers\MicrosoftGraphProvider;
use Illuminate\Console\Command;

class RediscoverMicrosoftAttachmentsCommand extends Command
{
    protected $signature = 'email:rediscover-microsoft-attachments {--account= : Specific email_accounts.id}';

    protected $description = 'Re-fetch Microsoft Graph attachment metadata for already synced emails';

    public function handle(MicrosoftGraphProvider $provider): int
    {
        $query = EmailAccount::query()
            ->where('provider', 'microsoft')
            ->where('status', 'connected');

        if ($this->option('account')) {
            $query->where('id', (int) $this->option('account'));
        }

        $accounts = $query->get();
        if ($accounts->isEmpty()) {
            $this->warn('No Microsoft accounts found.');
            return self::SUCCESS;
        }

        $createdTotal = 0;
        $queuedTotal = 0;

        foreach ($accounts as $account) {
            $this->info("Rediscovering attachments for {$account->email}");
            $emails = Email::query()->where('account_id', $account->id)->get();

            foreach ($emails as $email) {
                $attachments = $provider->listAttachmentMetadata($account, $email->provider_message_id);
                if (empty($attachments)) {
                    continue;
                }

                $created = 0;
                foreach ($attachments as $attachmentData) {
                    $row = EmailAttachment::query()->firstOrCreate(
                        [
                            'email_id' => $email->id,
                            'provider_attachment_id' => $attachmentData['provider_attachment_id'],
                        ],
                        [
                            'filename' => $attachmentData['filename'],
                            'original_filename' => $attachmentData['original_filename'] ?? $attachmentData['filename'],
                            'mime_type' => $attachmentData['mime_type'] ?? null,
                            'extension' => $attachmentData['extension']
                                ?? strtolower(pathinfo($attachmentData['filename'], PATHINFO_EXTENSION)),
                            'size' => $attachmentData['size'] ?? 0,
                            'download_status' => 'pending',
                        ]
                    );

                    if ($row->wasRecentlyCreated) {
                        $created++;
                        $createdTotal++;

                        $allowed = config('email.allowed_file_types', ['pdf']);
                        if (in_array(strtolower((string) $row->extension), $allowed, true)) {
                            DownloadAttachmentsJob::dispatch($row->id);
                            $queuedTotal++;
                        }
                    }
                }

                if ($created > 0) {
                    $email->update(['has_attachment' => true]);
                    $this->line("  + {$email->subject}: added {$created} attachment(s)");
                }
            }
        }

        $this->info("Done. Created {$createdTotal} attachment row(s), queued {$queuedTotal} download(s).");

        return self::SUCCESS;
    }
}
