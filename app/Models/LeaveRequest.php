<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'staff_id', 'approved_by_id', 'leave_type',
        'start_date', 'end_date', 'total_days',
        'reason', 'attachment_path', 'handover_staff_id',
        'status', 'decided_at', 'rejection_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'decided_at' => 'datetime',
    ];

    public function staff(): BelongsTo          { return $this->belongsTo(Staff::class); }
    public function approvedBy(): BelongsTo     { return $this->belongsTo(User::class, 'approved_by_id'); }
    public function handoverStaff(): BelongsTo  { return $this->belongsTo(Staff::class, 'handover_staff_id'); }
}
