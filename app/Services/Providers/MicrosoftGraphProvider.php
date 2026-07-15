<?php

namespace App\Services\Providers;

use App\Contracts\EmailProviderInterface;
use App\Models\EmailAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MicrosoftGraphProvider implements EmailProviderInterface
{
    protected string $baseUrl = 'https://graph.microsoft.com/v1.0';

    public function connect(array $payload): mixed
    {
        if (!isset($payload['code'])) {
            throw new RuntimeException('Microsoft OAuth authorization code is required.');
        }

        $response = Http::asForm()->post("https://login.microsoftonline.com/{$this->tenant()}/oauth2/v2.0/token", [
            'client_id' => config('email.providers_config.microsoft.client_id'),
            'client_secret' => config('email.providers_config.microsoft.client_secret'),
            'redirect_uri' => config('email.providers_config.microsoft.redirect_uri'),
            'code' => $payload['code'],
            'grant_type' => 'authorization_code',
            'scope' => 'offline_access Mail.Read User.Read',
        ])->throw()->json();

        return $response;
    }

    public function disconnect(EmailAccount $account): void
    {
        $account->update(['status' => 'disconnected']);
    }

    public function syncEmails(EmailAccount $account, array $filters = []): array
    {
        $account = $this->ensureFreshToken($account);

        $params = [
            '$top' => $filters['top'] ?? 50,
            '$select' => 'id,internetMessageId,subject,from,receivedDateTime,bodyPreview,hasAttachments',
            '$orderby' => 'receivedDateTime desc',
        ];

        // Prefer emails that contain attachments (Gmail-like behavior).
        if (!array_key_exists('has_attachment', $filters) || $filters['has_attachment'] !== false) {
            $params['$filter'] = 'hasAttachments eq true';
        }

        $response = $this->client($account)
            ->get('/me/mailFolders/inbox/messages', $params)
            ->throw()
            ->json();

        return collect($response['value'] ?? [])->map(function (array $row) use ($account): array {
            // Always attempt attachment metadata retrieval; do not trust hasAttachments alone.
            $attachments = $this->listAttachmentMetadata($account, $row['id']);

            return [
                'provider_message_id' => $row['id'],
                'internet_message_id' => $row['internetMessageId'] ?? null,
                'thread_id' => null,
                'subject' => $row['subject'] ?? null,
                'sender_name' => $row['from']['emailAddress']['name'] ?? null,
                'sender_email' => $row['from']['emailAddress']['address'] ?? null,
                'received_at' => $row['receivedDateTime'] ?? null,
                'body_preview' => $row['bodyPreview'] ?? null,
                'attachments' => $attachments,
            ];
        })->all();
    }

    /**
     * Fetch attachment metadata without downloading file content.
     */
    public function listAttachmentMetadata(EmailAccount $account, string $messageId): array
    {
        try {
            $response = $this->client($account)
                ->get($this->messagePath($messageId).'/attachments', [
                    // Never include @odata.type in $select — Graph returns 400 Bad Request.
                    '$select' => 'id,name,contentType,size',
                ])
                ->throw()
                ->json();
        } catch (\Throwable $exception) {
            Log::warning('Microsoft attachment metadata fetch failed.', [
                'account_id' => $account->id,
                'message_id' => $messageId,
                'error' => $exception->getMessage(),
            ]);

            return [];
        }

        $attachments = [];
        foreach ($response['value'] ?? [] as $item) {
            $type = $item['@odata.type'] ?? '';
            // Accept file attachments; skip item/reference attachments for download queue.
            if ($type && $type !== '#microsoft.graph.fileAttachment') {
                continue;
            }

            $filename = $item['name'] ?? null;
            if (!$filename) {
                continue;
            }

            $attachments[] = [
                'provider_attachment_id' => $item['id'],
                'filename' => $filename,
                'original_filename' => $filename,
                'mime_type' => $item['contentType'] ?? null,
                'extension' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
                'size' => $item['size'] ?? 0,
                'download_status' => 'pending',
            ];
        }

        return $attachments;
    }

    public function getEmails(EmailAccount $account, array $filters = []): array
    {
        return $this->syncEmails($account, $filters);
    }

    public function downloadAttachments(EmailAccount $account, array $emailData): array
    {
        $account = $this->ensureFreshToken($account);

        $wantedIds = collect($emailData['attachments'] ?? [])
            ->pluck('provider_attachment_id')
            ->filter()
            ->values()
            ->all();

        $response = $this->client($account)
            ->get($this->messagePath($emailData['provider_message_id']).'/attachments')
            ->throw()
            ->json();

        $attachments = [];
        foreach ($response['value'] ?? [] as $item) {
            $type = $item['@odata.type'] ?? '';
            if ($type && $type !== '#microsoft.graph.fileAttachment') {
                continue;
            }

            if (!empty($wantedIds) && !in_array($item['id'], $wantedIds, true)) {
                continue;
            }

            $attachments[] = [
                'provider_attachment_id' => $item['id'],
                'filename' => $item['name'] ?? 'attachment',
                'mime_type' => $item['contentType'] ?? null,
                'content' => isset($item['contentBytes']) ? base64_decode($item['contentBytes']) : '',
            ];
        }

        return $attachments;
    }

    public function refreshToken(EmailAccount $account): EmailAccount
    {
        if (!$account->refresh_token) {
            return $account;
        }

        $response = Http::asForm()->post("https://login.microsoftonline.com/{$this->tenant()}/oauth2/v2.0/token", [
            'client_id' => config('email.providers_config.microsoft.client_id'),
            'client_secret' => config('email.providers_config.microsoft.client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $account->refresh_token,
            'scope' => 'offline_access Mail.Read User.Read',
        ])->throw()->json();

        $account->update([
            'access_token' => $response['access_token'] ?? $account->access_token,
            'refresh_token' => $response['refresh_token'] ?? $account->refresh_token,
            'token_expiry' => now()->addSeconds((int) ($response['expires_in'] ?? 3600)),
        ]);

        return $account->refresh();
    }

    public function testConnection(array $payload): bool
    {
        return !empty($payload['access_token']);
    }

    public function getAuthUrl(): string
    {
        $query = http_build_query([
            'client_id' => config('email.providers_config.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('email.providers_config.microsoft.redirect_uri'),
            'response_mode' => 'query',
            'scope' => 'offline_access Mail.Read User.Read',
        ]);

        return "https://login.microsoftonline.com/{$this->tenant()}/oauth2/v2.0/authorize?{$query}";
    }

    protected function ensureFreshToken(EmailAccount $account): EmailAccount
    {
        if ($account->token_expiry && $account->token_expiry->gt(now()->addMinutes(2))) {
            return $account;
        }

        return $this->refreshToken($account);
    }

    protected function messagePath(string $messageId): string
    {
        return '/me/messages/'.rawurlencode($messageId);
    }

    protected function tenant(): string
    {
        return config('email.providers_config.microsoft.tenant', 'common');
    }

    protected function client(EmailAccount $account)
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($account->access_token)
            ->acceptJson();
    }
}
