<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GmailAttachment extends Model
{
    protected $fillable = [
        'gmail_message_id',
        'attachment_id',
        'filename',
        'mime_type',
        'size',
        'storage_path',
        'download_status',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(GmailMessage::class, 'gmail_message_id');
    }
}
