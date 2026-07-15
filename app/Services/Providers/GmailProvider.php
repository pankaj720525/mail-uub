<?php

namespace App\Services\Providers;

use App\Contracts\EmailProviderInterface;
use App\Models\EmailAccount;
use App\Models\GmailAccount;
use App\Services\GmailAuthService;
use App\Services\GmailService;
use App\Services\GmailTokenService;
use Illuminate\Support\Arr;
use RuntimeException;

class GmailProvider implements EmailProviderInterface
{
    public function __construct(
        protected GmailAuthService $authService,
        protected GmailService $gmailService,
        protected GmailTokenService $tokenService
    ) {
    }

    public function connect(array $payload): mixed
    {
        if (!isset($payload['code'], $payload['user_id'])) {
            throw new RuntimeException('Google OAuth code and user_id are required.');
        }

        return $this->authService->handleCallback($payload['code'], (int) $payload['user_id']);
    }

    public function disconnect(EmailAccount $account): void
    {
        $account->update(['status' => 'disconnected']);
    }

    public function syncEmails(EmailAccount $account, array $filters = []): array
    {
        $gmailAccount = $this->toGmailAccount($account);
        $this->gmailService->setAccount($gmailAccount);

        $result = $this->gmailService->listMessages($filters, null, 50);
        $messages = [];
        foreach ($result['messages'] ?? [] as $messageSummary) {
            $messages[] = $this->normalizeMessage($this->gmailService->getMessageDetails($messageSummary->getId()));
        }

        return $messages;
    }

    public function getEmails(EmailAccount $account, array $filters = []): array
    {
        return $this->syncEmails($account, $filters);
    }

    public function downloadAttachments(EmailAccount $account, array $emailData): array
    {
        $gmailAccount = $this->toGmailAccount($account);
        $this->gmailService->setAccount($gmailAccount);

        $downloads = [];
        foreach ($emailData['attachments'] ?? [] as $attachment) {
            $downloads[] = [
                'provider_attachment_id' => $attachment['provider_attachment_id'],
                'filename' => $attachment['filename'],
                'mime_type' => $attachment['mime_type'],
                'content' => $this->gmailService->getAttachmentContent(
                    $emailData['provider_message_id'],
                    $attachment['provider_attachment_id']
                ),
            ];
        }

        return $downloads;
    }

    public function refreshToken(EmailAccount $account): EmailAccount
    {
        $gmailAccount = $this->toGmailAccount($account);
        $refreshed = $this->tokenService->refreshTokenIfNeeded($gmailAccount);

        $account->update([
            'access_token' => $refreshed->access_token,
            'refresh_token' => $refreshed->refresh_token,
            'token_expiry' => $refreshed->expires_at,
        ]);

        return $account->refresh();
    }

    public function testConnection(array $payload): bool
    {
        return true;
    }

    public function getAuthUrl(): string
    {
        return $this->authService->getAuthUrl();
    }

    protected function normalizeMessage(array $message): array
    {
        $attachments = [];
        foreach ($message['attachments'] ?? [] as $attachment) {
            $attachments[] = [
                'provider_attachment_id' => $attachment['attachment_id'],
                'filename' => $attachment['filename'],
                'original_filename' => $attachment['filename'],
                'mime_type' => $attachment['mime_type'],
                'extension' => strtolower(pathinfo($attachment['filename'], PATHINFO_EXTENSION)),
                'size' => $attachment['size'] ?? 0,
                'download_status' => 'pending',
            ];
        }

        return [
            'provider_message_id' => $message['gmail_message_id'],
            'internet_message_id' => Arr::get($message, 'internet_message_id'),
            'thread_id' => Arr::get($message, 'thread_id'),
            'subject' => Arr::get($message, 'subject'),
            'sender_name' => Arr::get($message, 'sender_name'),
            'sender_email' => Arr::get($message, 'sender_email'),
            'received_at' => Arr::get($message, 'received_at'),
            'body_preview' => Arr::get($message, 'body_preview'),
            'attachments' => $attachments,
        ];
    }

    protected function toGmailAccount(EmailAccount $account): GmailAccount
    {
        return new GmailAccount([
            'id' => $account->id,
            'user_id' => $account->user_id,
            'google_email' => $account->email,
            'google_user_id' => (string) $account->id,
            'access_token' => $account->access_token,
            'refresh_token' => $account->refresh_token,
            'expires_at' => $account->token_expiry,
        ]);
    }
}
