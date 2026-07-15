<?php

namespace App\Jobs;

use App\Models\EmailAccount;
use App\Services\EmailProviderManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshOAuthTokenJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function handle(EmailProviderManager $providerManager): void
    {
        $accounts = EmailAccount::query()
            ->where('auth_type', 'oauth')
            ->whereNotNull('refresh_token')
            ->where(function ($query): void {
                $query->whereNull('token_expiry')
                    ->orWhere('token_expiry', '<=', now()->addMinutes(5));
            })
            ->get();

        foreach ($accounts as $account) {
            try {
                $providerManager->provider($account->provider)->refreshToken($account);
            } catch (\Throwable $exception) {
                Log::error('OAuth refresh failed.', [
                    'account_id' => $account->id,
                    'provider' => $account->provider,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
