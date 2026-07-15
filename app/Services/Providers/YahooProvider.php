<?php

namespace App\Services\Providers;

use App\Contracts\EmailProviderInterface;
use App\Models\EmailAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YahooProvider implements EmailProviderInterface
{
    protected string $authorizeUrl = 'https://api.login.yahoo.com/oauth2/request_auth';
    protected string $tokenUrl = 'https://api.login.yahoo.com/oauth2/get_token';
    protected string $userInfoUrl = 'https://api.login.yahoo.com/openid/v1/userinfo';

    public function connect(array $payload): mixed
    {
        if (!isset($payload['code'])) {
            throw new RuntimeException('Yahoo OAuth authorization code is required.');
        }

        $response = Http::asForm()
            ->withBasicAuth($this->config('client_id'), $this->config('client_secret'))
            ->post($this->tokenUrl, [
                'grant_type' => 'authorization_code',
                'redirect_uri' => $this->config('redirect_uri'),
                'code' => $payload['code'],
            ])
            ->throw()
            ->json();

        return $response;
    }

    public function disconnect(EmailAccount $account): void
    {
        $account->update(['status' => 'disconnected']);
    }

    public function syncEmails(EmailAccount $account, array $filters = []): array
    {
        $stream = $this->openStream($account);

        $uids = imap_search($stream, 'ALL', SE_UID) ?: [];
        rsort($uids);
        $uids = array_slice($uids, 0, (int) ($filters['limit'] ?? 50));

        $emails = [];
        foreach ($uids as $uid) {
            $overview = imap_fetch_overview($stream, (string) $uid, FT_UID);
            if (!$overview || empty($overview[0])) {
                continue;
            }

            $item = $overview[0];
            $emails[] = [
                'provider_message_id' => (string) $uid,
                'internet_message_id' => $item->message_id ?? null,
                'thread_id' => null,
                'subject' => isset($item->subject) ? $this->decodeMime($item->subject) : null,
                'sender_name' => null,
                'sender_email' => $item->from ?? null,
                'received_at' => isset($item->date) ? date('Y-m-d H:i:s', strtotime($item->date)) : null,
                'body_preview' => null,
                'attachments' => $this->parseAttachments($stream, (int) $uid),
            ];
        }

        imap_close($stream);

        return $emails;
    }

    public function getEmails(EmailAccount $account, array $filters = []): array
    {
        return $this->syncEmails($account, $filters);
    }

    public function downloadAttachments(EmailAccount $account, array $emailData): array
    {
        $stream = $this->openStream($account);
        $uid = (int) $emailData['provider_message_id'];

        $downloads = [];
        foreach ($emailData['attachments'] ?? [] as $attachment) {
            $partNumber = $attachment['provider_attachment_id'];
            $raw = imap_fetchbody($stream, $uid, (string) $partNumber, FT_UID);
            $downloads[] = [
                'provider_attachment_id' => $partNumber,
                'filename' => $attachment['filename'],
                'mime_type' => $attachment['mime_type'] ?? null,
                'content' => $this->decodePart($raw, $attachment['encoding'] ?? 3),
            ];
        }

        imap_close($stream);

        return $downloads;
    }

    public function refreshToken(EmailAccount $account): EmailAccount
    {
        if (!$account->refresh_token) {
            return $account;
        }

        $response = Http::asForm()
            ->withBasicAuth($this->config('client_id'), $this->config('client_secret'))
            ->post($this->tokenUrl, [
                'grant_type' => 'refresh_token',
                'redirect_uri' => $this->config('redirect_uri'),
                'refresh_token' => $account->refresh_token,
            ])
            ->throw()
            ->json();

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
            'client_id' => $this->config('client_id'),
            'redirect_uri' => $this->config('redirect_uri'),
            'response_type' => 'code',
            'scope' => $this->config('scope', 'openid email profile'),
        ]);

        return "{$this->authorizeUrl}?{$query}";
    }

    public function fetchUserEmail(string $accessToken): ?string
    {
        try {
            $info = Http::withToken($accessToken)
                ->acceptJson()
                ->get($this->userInfoUrl)
                ->throw()
                ->json();

            return $info['email'] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function openStream($account = null)
    {
        if (!function_exists('imap_open')) {
            throw new RuntimeException('PHP IMAP extension is required for the Yahoo provider.');
        }

        $host = $this->config('imap_host', 'imap.mail.yahoo.com');
        $port = $this->config('imap_port', 993);
        $mailbox = '{'.$host.':'.$port.'/imap/ssl/xoauth2}INBOX';

        $stream = @imap_open($mailbox, $account->email, (string) $account->access_token);
        if (!$stream) {
            throw new RuntimeException('Failed to connect to Yahoo IMAP via XOAUTH2: '.imap_last_error());
        }

        return $stream;
    }

    protected function parseAttachments($stream, int $uid): array
    {
        $structure = imap_fetchstructure($stream, $uid, FT_UID);
        if (!$structure || empty($structure->parts)) {
            return [];
        }

        $attachments = [];
        foreach ($structure->parts as $index => $part) {
            $partNumber = (string) ($index + 1);
            $filename = $this->partFilename($part);
            if (!$filename) {
                continue;
            }

            $attachments[] = [
                'provider_attachment_id' => $partNumber,
                'filename' => $filename,
                'original_filename' => $filename,
                'mime_type' => $this->partMimeType($part),
                'extension' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
                'size' => $part->bytes ?? 0,
                'encoding' => $part->encoding ?? 3,
                'download_status' => 'pending',
            ];
        }

        return $attachments;
    }

    protected function partFilename($part): ?string
    {
        if (!empty($part->dparameters)) {
            foreach ($part->dparameters as $param) {
                if (strcasecmp($param->attribute, 'filename') === 0) {
                    return $this->decodeMime($param->value);
                }
            }
        }

        if (!empty($part->parameters)) {
            foreach ($part->parameters as $param) {
                if (strcasecmp($param->attribute, 'name') === 0) {
                    return $this->decodeMime($param->value);
                }
            }
        }

        return null;
    }

    protected function partMimeType($part): ?string
    {
        $primary = [
            0 => 'text',
            1 => 'multipart',
            2 => 'message',
            3 => 'application',
            4 => 'audio',
            5 => 'image',
            6 => 'video',
            7 => 'other',
        ];

        $type = $primary[$part->type] ?? 'application';
        $subtype = strtolower($part->subtype ?? 'octet-stream');

        return "{$type}/{$subtype}";
    }

    protected function decodePart(string $raw, int $encoding): string
    {
        return match ($encoding) {
            3 => base64_decode($raw),
            4 => quoted_printable_decode($raw),
            default => $raw,
        };
    }

    protected function decodeMime(string $value): string
    {
        $decoded = imap_mime_header_decode($value);
        $result = '';
        foreach ($decoded as $part) {
            $result .= $part->text;
        }

        return $result !== '' ? $result : $value;
    }

    protected function config(string $key, mixed $default = null): mixed
    {
        return config("email.providers_config.yahoo.{$key}", $default);
    }
}
