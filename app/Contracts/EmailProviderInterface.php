<?php

namespace App\Contracts;

use App\Models\EmailAccount;

interface EmailProviderInterface
{
    public function connect(array $payload): mixed;

    public function disconnect(EmailAccount $account): void;

    public function syncEmails(EmailAccount $account, array $filters = []): array;

    public function getEmails(EmailAccount $account, array $filters = []): array;

    public function downloadAttachments(EmailAccount $account, array $emailData): array;

    public function refreshToken(EmailAccount $account): EmailAccount;

    public function testConnection(array $payload): bool;
}
