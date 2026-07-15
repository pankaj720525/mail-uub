<?php

namespace App\Providers;

use App\Repositories\Contracts\EmailAccountRepositoryInterface;
use App\Repositories\Contracts\EmailRepositoryInterface;
use App\Repositories\Eloquent\EmailAccountRepository;
use App\Repositories\Eloquent\EmailRepository;
use App\Events\AttachmentDownloaded;
use App\Events\DuplicateEmailSkipped;
use App\Events\EmailSyncCompleted;
use App\Events\EmailSyncStarted;
use App\Listeners\WriteSyncLog;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EmailAccountRepositoryInterface::class, EmailAccountRepository::class);
        $this->app->bind(EmailRepositoryInterface::class, EmailRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(EmailSyncStarted::class, [WriteSyncLog::class, 'handle']);
        Event::listen(EmailSyncCompleted::class, [WriteSyncLog::class, 'handle']);
        Event::listen(DuplicateEmailSkipped::class, [WriteSyncLog::class, 'handle']);
        Event::listen(AttachmentDownloaded::class, [WriteSyncLog::class, 'handle']);
    }
}
