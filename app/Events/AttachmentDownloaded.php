<?php

namespace App\Events;

use App\Models\EmailAttachment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttachmentDownloaded
{
    use Dispatchable, SerializesModels;

    public function __construct(public EmailAttachment $attachment)
    {
    }
}
