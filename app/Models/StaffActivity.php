<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StaffActivity extends Model
{
    protected $table = 'staff_activities';

    protected $fillable = [
        'number', 'staff_id', 'user_id', 'brand_id', 'reviewed_by_id',
        'related_type', 'related_id',
        'activity_date', 'activity_type', 'work_location',
        'start_time', 'end_time', 'hours_logged',
        'summary', 'output', 'challenges', 'next_action',
        'support_needed', 'details',
        'status', 'submitted_at', 'reviewed_at', 'review_comment', 'performance_rating',
    ];

    protected $casts = [
        'activity_date'  => 'date',
        'support_needed' => 'boolean',
        'details'        => 'array',
        'submitted_at'   => 'datetime',
        'reviewed_at'    => 'datetime',
        'hours_logged'   => 'decimal:2',
    ];

    public function staff(): BelongsTo      { return $this->belongsTo(Staff::class); }
    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function brand(): BelongsTo      { return $this->belongsTo(Brand::class); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by_id'); }
    public function related(): MorphTo      { return $this->morphTo(); }
}
