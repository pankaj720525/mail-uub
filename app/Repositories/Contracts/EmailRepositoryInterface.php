<?php

namespace App\Repositories\Contracts;

use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EmailRepositoryInterface
{
    public function paginateByAccount(EmailAccount $account, int $limit = 15): LengthAwarePaginator;

    public function findByProviderMessageId(string $providerMessageId): ?Email;

    public function createEmailWithAttachments(EmailAccount $account, array $messageData): Email;

    public function pendingAttachments(?EmailAccount $account = null): Collection;

    public function markAttachmentDownloaded(EmailAttachment $attachment, string $storagePath): bool;

    public function markAttachmentFailed(EmailAttachment $attachment): bool;
}
