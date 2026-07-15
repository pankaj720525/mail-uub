<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Email extends Model
{
    protected $fillable = [
        'account_id',
        'provider_message_id',
        'internet_message_id',
        'thread_id',
        'subject',
        'sender_name',
        'sender_email',
        'received_at',
        'body_preview',
        'has_attachment',
        'synced_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'synced_at' => 'datetime',
        'has_attachment' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(EmailAccount::class, 'account_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EmailAttachment::class, 'email_id');
    }
}
