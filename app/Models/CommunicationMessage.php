<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CommunicationMessage extends Model
{
    use BelongsToBrand;

    protected $table = 'communication_messages';

    protected $fillable = [
        'brand_id', 'client_id', 'user_id',
        'related_type', 'related_id', 'conversation_id',
        'channel', 'direction', 'recipient',
        'template', 'subject', 'body',
        'message_type', 'status', 'error_reason', 'cost', 'sent_at', 'read_at',
        'provider_message_id', 'provider_status', 'in_reply_to_id',
        'json_payload', 'interactive', 'media_type', 'media_url',
    ];

    protected $casts = [
        'cost'         => 'decimal:4',
        'sent_at'      => 'datetime',
        'read_at'      => 'datetime',
        'json_payload' => 'array',
        'interactive'  => 'array',
    ];

    public function brand(): BelongsTo  { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function related(): MorphTo  { return $this->morphTo(); }
}
