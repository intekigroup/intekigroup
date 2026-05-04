<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    protected $fillable = [
        'approvable_type', 'approvable_id',
        'requested_by_id', 'approver_id',
        'reason', 'comment', 'status', 'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function approvable(): MorphTo    { return $this->morphTo(); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by_id'); }
    public function approver(): BelongsTo    { return $this->belongsTo(User::class, 'approver_id'); }
}
