<?php

namespace App\Console\Commands;

use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use App\Models\GmailAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateGmailDataCommand extends Command
{
    protected $signature = 'email:migrate-gmail-data';

    protected $description = 'Migrate existing Gmail tables into generic email_* tables';

    public function handle(): int
    {
        $gmailAccounts = GmailAccount::with(['messages.attachments'])->get();
        if ($gmailAccounts->isEmpty()) {
            $this->info('No gmail_accounts records found. Nothing to migrate.');
            return self::SUCCESS;
        }

        $migratedAccounts = 0;
        $migratedEmails = 0;
        $migratedAttachments = 0;

        DB::transaction(function () use (
            $gmailAccounts,
            &$migratedAccounts,
            &$migratedEmails,
            &$migratedAttachments
        ): void {
            foreach ($gmailAccounts as $gmailAccount) {
                $emailAccount = EmailAccount::updateOrCreate(
                    [
                        'provider' => 'gmail',
                        'email' => $gmailAccount->google_email,
                    ],
                    [
                        'user_id' => $gmailAccount->user_id,
                        'auth_type' => 'oauth',
                        'access_token' => $gmailAccount->access_token,
                        'refresh_token' => $gmailAccount->refresh_token,
                        'token_expiry' => $gmailAccount->expires_at,
                        'status' => 'connected',
                        'last_sync_at' => optional($gmailAccount->messages)->max('synced_at'),
                    ]
                );

                $migratedAccounts++;

                foreach ($gmailAccount->messages as $gmailMessage) {
                    $email = Email::updateOrCreate(
                        ['provider_message_id' => $gmailMessage->gmail_message_id],
                        [
                            'account_id' => $emailAccount->id,
                            'internet_message_id' => null,
                            'thread_id' => $gmailMessage->thread_id,
                            'subject' => $gmailMessage->subject,
                            'sender_name' => $gmailMessage->sender_name,
                            'sender_email' => $gmailMessage->sender_email,
                            'received_at' => $gmailMessage->received_at,
                            'body_preview' => null,
                            'has_attachment' => $gmailMessage->attachments->isNotEmpty(),
                            'synced_at' => $gmailMessage->synced_at,
                        ]
                    );

                    $migratedEmails++;

                    foreach ($gmailMessage->attachments as $gmailAttachment) {
                        EmailAttachment::updateOrCreate(
                            [
                                'email_id' => $email->id,
                                'provider_attachment_id' => $gmailAttachment->attachment_id,
                            ],
                            [
                                'filename' => $gmailAttachment->filename,
                                'original_filename' => $gmailAttachment->filename,
                                'mime_type' => $gmailAttachment->mime_type,
                                'extension' => strtolower(pathinfo($gmailAttachment->filename, PATHINFO_EXTENSION)),
                                'size' => $gmailAttachment->size ?? 0,
                                'storage_path' => $gmailAttachment->storage_path,
                                'download_status' => $gmailAttachment->download_status ?? 'pending',
                                'downloaded_at' => $gmailAttachment->download_status === 'downloaded'
                                    ? $gmailAttachment->updated_at
                                    : null,
                            ]
                        );

                        $migratedAttachments++;
                    }
                }
            }
        });

        $this->info("Migrated {$migratedAccounts} accounts, {$migratedEmails} emails, {$migratedAttachments} attachments.");

        return self::SUCCESS;
    }
}
