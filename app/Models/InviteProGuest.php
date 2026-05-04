<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InviteProGuest extends Model
{
    protected $table = 'invitepro_guests';

    protected $fillable = [
        'event_id', 'card_number', 'name', 'phone', 'whatsapp',
        'card_type', 'allowed_guests', 'table_number', 'is_vip',
        'side', 'qr_token', 'status', 'scanned_at',
    ];

    protected $casts = [
        'is_vip'     => 'boolean',
        'scanned_at' => 'datetime',
    ];

    public function event(): BelongsTo { return $this->belongsTo(InviteProEvent::class, 'event_id'); }
}
