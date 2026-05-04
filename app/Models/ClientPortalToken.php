<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPortalToken extends Model
{
    protected $fillable = [
        'client_id', 'created_by_id', 'token', 'expires_at', 'last_used_at', 'sent_via',
    ];

    protected $casts = [
        'expires_at'   => 'datetime',
        'last_used_at' => 'datetime',
    ];

    public function client(): BelongsTo   { return $this->belongsTo(Client::class); }
    public function createdBy(): BelongsTo{ return $this->belongsTo(User::class, 'created_by_id'); }

    public function isValid(): bool
    {
        return $this->expires_at && $this->expires_at->isFuture();
    }
}
