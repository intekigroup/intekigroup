<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotSession extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'phone', 'brand_id', 'flow_id', 'current_step_key',
        'context', 'handed_off', 'handoff_until', 'expires_at',
    ];

    protected $casts = [
        'context'       => 'array',
        'handed_off'    => 'boolean',
        'handoff_until' => 'datetime',
        'expires_at'    => 'datetime',
    ];

    public function flow(): BelongsTo  { return $this->belongsTo(BotFlow::class, 'flow_id'); }
    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isHandedOff(): bool
    {
        return $this->handed_off && $this->handoff_until && $this->handoff_until->isFuture();
    }
}
