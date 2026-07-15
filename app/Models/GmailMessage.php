<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GmailMessage extends Model
{
    protected $fillable = [
        'gmail_account_id',
        'gmail_message_id',
        'thread_id',
        'subject',
        'sender_name',
        'sender_email',
        'received_at',
        'processed',
        'synced_at',
    ];

    protected $casts = [
        'processed' => 'boolean',
        'received_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function gmailAccount(): BelongsTo
    {
        return $this->belongsTo(GmailAccount::class, 'gmail_account_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(GmailAttachment::class, 'gmail_message_id');
    }
}
