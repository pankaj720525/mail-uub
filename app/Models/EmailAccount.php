<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailAccount extends Model
{
    protected $fillable = [
        'user_id',
        'provider',
        'auth_type',
        'email',
        'access_token',
        'refresh_token',
        'token_expiry',
        'password',
        'imap_host',
        'imap_port',
        'encryption',
        'status',
        'last_sync_at',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'password' => 'encrypted',
        'token_expiry' => 'datetime',
        'last_sync_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class, 'account_id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(EmailSyncLog::class, 'account_id');
    }

    public function isExpired(): bool
    {
        return $this->token_expiry ? $this->token_expiry->isPast() : true;
    }

    public function expiresSoon(int $minutes = 5): bool
    {
        return $this->token_expiry ? $this->token_expiry->copy()->subMinutes($minutes)->isPast() : true;
    }
}
