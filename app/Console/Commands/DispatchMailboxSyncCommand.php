<?php

namespace App\Console\Commands;

use App\Jobs\SyncMailboxJob;
use App\Models\EmailAccount;
use Illuminate\Console\Command;

class DispatchMailboxSyncCommand extends Command
{
    protected $signature = 'email:sync-mailboxes';

    protected $description = 'Dispatch SyncMailboxJob for all connected accounts';

    public function handle(): int
    {
        $accounts = EmailAccount::query()->where('status', 'connected')->pluck('id');
        foreach ($accounts as $accountId) {
            SyncMailboxJob::dispatch((int) $accountId);
        }

        $this->info("Dispatched sync for {$accounts->count()} account(s).");
        return self::SUCCESS;
    }
}
