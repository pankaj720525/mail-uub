<?php

namespace App\Repositories\Eloquent;

use App\Models\EmailAccount;
use App\Repositories\Contracts\EmailAccountRepositoryInterface;
use Illuminate\Support\Collection;

class EmailAccountRepository implements EmailAccountRepositoryInterface
{
    public function allConnected(): Collection
    {
        return EmailAccount::query()->where('status', 'connected')->get();
    }

    public function findById(int $id): ?EmailAccount
    {
        return EmailAccount::find($id);
    }

    public function findByProviderAndEmail(string $provider, string $email): ?EmailAccount
    {
        return EmailAccount::query()
            ->where('provider', $provider)
            ->where('email', $email)
            ->first();
    }

    public function save(array $attributes): EmailAccount
    {
        return EmailAccount::create($attributes);
    }

    public function updateStatus(EmailAccount $account, string $status, ?\DateTimeInterface $lastSyncAt = null): bool
    {
        $payload = ['status' => $status];
        if ($lastSyncAt) {
            $payload['last_sync_at'] = $lastSyncAt;
        }

        return $account->update($payload);
    }
}
