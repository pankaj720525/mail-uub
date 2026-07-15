<?php

namespace App\Jobs;

use App\Models\EmailAccount;
use App\Services\EmailSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncMailboxJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $accountId, public array $filters = [])
    {
    }

    public function handle(EmailSyncService $syncService): void
    {
        $account = EmailAccount::find($this->accountId);
        if (!$account || $account->status !== 'connected') {
            return;
        }

        $syncService->syncAccount($account, $this->filters);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SyncMailboxJob failed.', [
            'account_id' => $this->accountId,
            'error' => $exception->getMessage(),
        ]);
    }
}
