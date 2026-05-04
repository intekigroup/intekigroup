<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotStep extends Model
{
    protected $fillable = [
        'flow_id', 'key', 'type', 'prompt', 'options',
        'next', 'action', 'action_config', 'position',
    ];

    protected $casts = [
        'options'       => 'array',
        'next'          => 'array',
        'action_config' => 'array',
    ];

    public function flow(): BelongsTo { return $this->belongsTo(BotFlow::class, 'flow_id'); }
}
