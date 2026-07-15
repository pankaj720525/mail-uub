<?php

namespace App\Repositories\Contracts;

use App\Models\EmailAccount;
use Illuminate\Support\Collection;

interface EmailAccountRepositoryInterface
{
    public function allConnected(): Collection;

    public function findById(int $id): ?EmailAccount;

    public function findByProviderAndEmail(string $provider, string $email): ?EmailAccount;

    public function save(array $attributes): EmailAccount;

    public function updateStatus(EmailAccount $account, string $status, ?\DateTimeInterface $lastSyncAt = null): bool;
}
