<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $fillable = [
        'number', 'period_month', 'payment_date',
        'brand_id', 'prepared_by_id', 'approved_by_id',
        'gross_total', 'deduction_total', 'net_total',
        'status', 'is_locked',
    ];

    protected $casts = [
        'period_month'    => 'date',
        'payment_date'    => 'date',
        'gross_total'     => 'decimal:2',
        'deduction_total' => 'decimal:2',
        'net_total'       => 'decimal:2',
        'is_locked'       => 'boolean',
    ];

    public function brand(): BelongsTo      { return $this->belongsTo(Brand::class); }
    public function preparedBy(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by_id'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_id'); }
    public function lines(): HasMany        { return $this->hasMany(PayrollLine::class); }
}
