<?php

namespace App\Events;

use App\Models\EmailAccount;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DuplicateEmailSkipped
{
    use Dispatchable, SerializesModels;

    public function __construct(public EmailAccount $account, public string $providerMessageId)
    {
    }
}
