<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAdvance extends Model
{
    protected $fillable = [
        'number', 'staff_id', 'approved_by_id',
        'amount', 'reason',
        'deduction_method', 'deduction_month', 'installment_amount',
        'paid_amount', 'outstanding', 'status', 'paid_at', 'rejection_reason',
    ];

    protected $casts = [
        'amount'             => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'paid_amount'        => 'decimal:2',
        'outstanding'        => 'decimal:2',
        'deduction_month'    => 'date',
        'paid_at'            => 'date',
    ];

    public function staff(): BelongsTo      { return $this->belongsTo(Staff::class); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_id'); }
}
