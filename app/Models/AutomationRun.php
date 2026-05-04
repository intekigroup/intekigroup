<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRun extends Model
{
    protected $fillable = [
        'rule_id', 'ran_at', 'candidates', 'applied', 'skipped', 'failed', 'summary',
    ];

    protected $casts = [
        'ran_at' => 'datetime',
    ];

    public function rule(): BelongsTo { return $this->belongsTo(AutomationRule::class, 'rule_id'); }
}
