<?php

namespace App\Console\Commands;

use App\Models\EmailAccount;
use App\Models\GmailAccount;
use App\Services\EmailSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncGmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'gmail:sync 
                            {--account= : Specific Gmail account ID to sync} 
                            {--sender= : Filter emails by sender} 
                            {--subject= : Filter emails by subject} 
                            {--label=INBOX : Gmail label to search} 
                            {--unread-only : Sync unread only (default: sync both read and unread)}';

    /**
     * The console command description.
     */
    protected $description = 'Synchronize Gmail emails through the provider-agnostic sync service';

    /**
     * Create a new command instance.
     */
    public function __construct(protected EmailSyncService $syncService)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!config('gmail.sync_enabled', true)) {
            $this->warn("Gmail synchronization is disabled in configuration.");
            return 0;
        }

        $accountId = $this->option('account');
        $accounts = $accountId 
            ? GmailAccount::where('id', $accountId)->get()
            : GmailAccount::all();

        if ($accounts->isEmpty()) {
            $this->info("No connected Gmail accounts found to sync.");
            return 0;
        }

        $filters = [
            'sender' => $this->option('sender'),
            'subject' => $this->option('subject'),
            'label' => $this->option('label') ?? 'INBOX',
            'is_unread' => $this->option('unread-only'),
        ];

        $this->info("Starting Gmail sync process...");
        Log::info("SyncGmailCommand started. Filters: ", $filters);

        foreach ($accounts as $account) {
            $this->info("Syncing account: {$account->google_email}");
            try {
                $generic = EmailAccount::firstOrCreate(
                    ['provider' => 'gmail', 'email' => $account->google_email],
                    [
                        'user_id' => $account->user_id,
                        'auth_type' => 'oauth',
                        'access_token' => $account->access_token,
                        'refresh_token' => $account->refresh_token,
                        'token_expiry' => $account->expires_at,
                        'status' => 'connected',
                    ]
                );

                $result = $this->syncService->syncAccount($generic, $filters);
                $this->info(
                    "Successfully synced {$result['imported']} messages and queued {$result['queued_attachments']} attachments."
                );
            } catch (\Exception $e) {
                $this->error("Failed to sync account {$account->google_email}: {$e->getMessage()}");
                Log::error("SyncGmailCommand error for {$account->google_email}: " . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $this->info("Gmail sync process complete.");
        return 0;
    }
}
