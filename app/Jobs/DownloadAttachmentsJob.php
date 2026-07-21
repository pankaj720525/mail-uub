<?php

namespace App\Jobs;

use App\Events\AttachmentDownloaded;
use App\Models\EmailAttachment;
use App\Services\EmailProviderManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadAttachmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $attachmentId)
    {
    }

    public function handle(EmailProviderManager $providerManager): void
    {
        $attachment = EmailAttachment::with('email.account')->find($this->attachmentId);
        if (!$attachment || $attachment->download_status === 'downloaded') {
            return;
        }

        $extension = $attachment->extension ?: strtolower(pathinfo($attachment->filename, PATHINFO_EXTENSION));
        $allowedExtensions = array_map('strtolower', config('email.allowed_file_types', ['pdf']));
        if (!in_array(strtolower((string) $extension), $allowedExtensions, true)) {
            $attachment->update(['download_status' => 'failed']);
            return;
        }

        $account = $attachment->email?->account;
        if (!$account) {
            $attachment->update(['download_status' => 'failed']);
            return;
        }

        $provider = $providerManager->provider($account->provider);
        $payload = [
            'provider_message_id' => $attachment->email->provider_message_id,
            'attachments' => [[
                'provider_attachment_id' => $attachment->provider_attachment_id,
                'filename' => $attachment->filename,
                'mime_type' => $attachment->mime_type,
            ]],
        ];

        $downloads = $provider->downloadAttachments($account, $payload);
        $download = collect($downloads)->first(function (array $item) use ($attachment) {
            return ($item['provider_attachment_id'] ?? null) === $attachment->provider_attachment_id;
        }) ?? ($downloads[0] ?? null);

        if (!$download || empty($download['content'])) {
            $attachment->update(['download_status' => 'failed']);
            return;
        }

        $disk = config('email.storage_disk', 'local');
        $pathPrefix = trim(config('email.attachment_path', 'email-attachments'), '/');
        $extension = $attachment->extension ?: strtolower(pathinfo($attachment->filename, PATHINFO_EXTENSION));
        $storedFilename = Str::slug(pathinfo($attachment->filename, PATHINFO_FILENAME)).'_'.Str::random(10).'.'.$extension;
        $storagePath = "{$pathPrefix}/{$account->id}/".date('Y/m')."/{$storedFilename}";
        Storage::disk($disk)->put($storagePath, $download['content']);

        $attachment->update([
            'storage_path' => $storagePath,
            'download_status' => 'downloaded',
            'downloaded_at' => now(),
        ]);

        event(new AttachmentDownloaded($attachment));
    }
}
