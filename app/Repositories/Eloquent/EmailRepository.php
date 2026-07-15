<?php

namespace App\Repositories\Eloquent;

use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use App\Repositories\Contracts\EmailRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EmailRepository implements EmailRepositoryInterface
{
    public function paginateByAccount(EmailAccount $account, int $limit = 15): LengthAwarePaginator
    {
        return Email::query()
            ->where('account_id', $account->id)
            ->withCount('attachments')
            ->latest('received_at')
            ->paginate($limit);
    }

    public function findByProviderMessageId(string $providerMessageId): ?Email
    {
        return Email::query()
            ->where('provider_message_id', $providerMessageId)
            ->first();
    }

    public function createEmailWithAttachments(EmailAccount $account, array $messageData): Email
    {
        return DB::transaction(function () use ($account, $messageData): Email {
            try {
                $email = Email::query()->create([
                    'account_id' => $account->id,
                    'provider_message_id' => $messageData['provider_message_id'],
                    'internet_message_id' => $messageData['internet_message_id'] ?? null,
                    'thread_id' => $messageData['thread_id'] ?? null,
                    'subject' => $messageData['subject'] ?? null,
                    'sender_name' => $messageData['sender_name'] ?? null,
                    'sender_email' => $messageData['sender_email'] ?? null,
                    'received_at' => $messageData['received_at'] ?? null,
                    'body_preview' => $messageData['body_preview'] ?? null,
                    'has_attachment' => !empty($messageData['attachments']),
                    'synced_at' => now(),
                ]);
            } catch (QueryException $exception) {
                if ($exception->getCode() === '23000') {
                    return Email::query()
                        ->where('provider_message_id', $messageData['provider_message_id'])
                        ->firstOrFail();
                }

                throw $exception;
            }

            foreach ($messageData['attachments'] ?? [] as $attachmentData) {
                EmailAttachment::query()->updateOrCreate(
                    [
                        'email_id' => $email->id,
                        'provider_attachment_id' => $attachmentData['provider_attachment_id'] ?? null,
                    ],
                    [
                        'filename' => $attachmentData['filename'],
                        'original_filename' => $attachmentData['original_filename'] ?? $attachmentData['filename'],
                        'mime_type' => $attachmentData['mime_type'] ?? null,
                        'extension' => $attachmentData['extension'] ?? strtolower(pathinfo($attachmentData['filename'], PATHINFO_EXTENSION)),
                        'size' => $attachmentData['size'] ?? 0,
                        'download_status' => $attachmentData['download_status'] ?? 'pending',
                    ]
                );
            }

            return $email->load('attachments');
        });
    }

    public function pendingAttachments(?EmailAccount $account = null): Collection
    {
        $query = EmailAttachment::query()
            ->where('download_status', 'pending')
            ->with('email.account');

        if ($account) {
            $query->whereHas('email', function ($builder) use ($account): void {
                $builder->where('account_id', $account->id);
            });
        }

        return $query->get();
    }

    public function markAttachmentDownloaded(EmailAttachment $attachment, string $storagePath): bool
    {
        return $attachment->update([
            'storage_path' => $storagePath,
            'download_status' => 'downloaded',
            'downloaded_at' => now(),
        ]);
    }

    public function markAttachmentFailed(EmailAttachment $attachment): bool
    {
        return $attachment->update(['download_status' => 'failed']);
    }
}
