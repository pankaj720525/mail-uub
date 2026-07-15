<?php

namespace App\Services\Providers;

use App\Contracts\EmailProviderInterface;
use App\Models\EmailAccount;
use RuntimeException;

class ImapProvider implements EmailProviderInterface
{
    protected ?string $lastError = null;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function connect(array $payload): mixed
    {
        if (!$this->testConnection($payload)) {
            throw new RuntimeException('IMAP test connection failed.');
        }

        return $payload;
    }

    public function disconnect(EmailAccount $account): void
    {
        $account->update(['status' => 'disconnected']);
    }

    public function syncEmails(EmailAccount $account, array $filters = []): array
    {
        $mailbox = $this->mailboxString($account);
        $stream = @imap_open($mailbox, $account->email, (string) $account->password, 0, 1);
        if (!$stream) {
            throw new RuntimeException('Failed to connect to IMAP mailbox.');
        }

        // Determine search query
        $uids = false;
        $host = strtolower($account->imap_host);
        
        // 1. Check if Gmail IMAP and use X-GM-RAW
        if (str_contains($host, 'gmail.com') || str_contains($host, 'googlemail.com')) {
            @imap_errors();
            $uids = @imap_search($stream, 'X-GM-RAW "has:attachment"', SE_UID);
        }

        // 2. Try standard multipart/mixed search if X-GM-RAW didn't run or returned nothing
        if ($uids === false || empty($uids)) {
            @imap_errors();
            $uids = @imap_search($stream, 'HEADER "Content-Type" "multipart/mixed"', SE_UID);
        }

        // 3. Fallback to ALL
        if ($uids === false || empty($uids)) {
            @imap_errors();
            $uids = @imap_search($stream, 'ALL', SE_UID) ?: [];
        }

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
        $mailbox = $this->mailboxString($account);
        $stream = @imap_open($mailbox, $account->email, (string) $account->password, 0, 1);
        if (!$stream) {
            throw new RuntimeException('Failed to connect to IMAP mailbox for attachment download.');
        }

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
        return $account;
    }

    public function testConnection(array $payload): bool
    {
        if (!function_exists('imap_open')) {
            $this->lastError = 'PHP IMAP extension is not enabled/installed on this server.';
            return false;
        }

        $mailbox = '{'.$payload['imap_host'].':'.$payload['imap_port'].'/imap/'.$payload['encryption'].'}INBOX';
        
        // Clear previous IMAP errors
        @imap_errors();

        $stream = @imap_open($mailbox, $payload['email'], $payload['password'], 0, 1);
        if (!$stream) {
            $errors = imap_errors();
            $this->lastError = $errors ? implode('; ', $errors) : 'Unknown IMAP connection error.';
            return false;
        }

        imap_close($stream);
        return true;
    }

    protected function mailboxString(EmailAccount $account): string
    {
        $encryption = $account->encryption ?: 'ssl';
        return '{'.$account->imap_host.':'.$account->imap_port.'/imap/'.$encryption.'}INBOX';
    }

    protected function parseAttachments($stream, int $uid): array
    {
        $structure = imap_fetchstructure($stream, $uid, FT_UID);
        if (!$structure) {
            return [];
        }

        $attachments = [];
        $this->extractParts($stream, $uid, $structure, $attachments, '');
        return $attachments;
    }

    protected function extractParts($stream, int $uid, $structure, &$attachments, string $prefix = ''): void
    {
        if (empty($structure->parts)) {
            return;
        }

        foreach ($structure->parts as $index => $part) {
            $partNumber = $prefix === '' ? (string) ($index + 1) : $prefix . '.' . ($index + 1);
            
            $filename = $this->partFilename($part);
            if (!$filename && isset($part->disposition) && strcasecmp($part->disposition, 'attachment') === 0) {
                $subtype = strtolower($part->subtype ?? 'bin');
                $filename = 'attachment.'.$subtype;
            }

            if ($filename) {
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

            if (!empty($part->parts)) {
                $this->extractParts($stream, $uid, $part, $attachments, $partNumber);
            }
        }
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
}
