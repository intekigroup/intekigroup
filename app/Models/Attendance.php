<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'staff_id', 'date', 'check_in', 'check_out',
        'status', 'work_location', 'notes', 'approved_by_id',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function staff(): BelongsTo      { return $this->belongsTo(Staff::class); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_id'); }
}
