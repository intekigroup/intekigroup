<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollLine extends Model
{
    protected $fillable = [
        'payroll_run_id', 'staff_id',
        'basic_salary', 'allowances', 'overtime', 'commission', 'bonus',
        'advance_deduction', 'absence_deduction', 'other_deduction',
        'gross_pay', 'net_pay',
        'payment_method', 'status', 'paid_at', 'breakdown',
    ];

    protected $casts = [
        'basic_salary'      => 'decimal:2',
        'allowances'        => 'decimal:2',
        'overtime'          => 'decimal:2',
        'commission'        => 'decimal:2',
        'bonus'             => 'decimal:2',
        'advance_deduction' => 'decimal:2',
        'absence_deduction' => 'decimal:2',
        'other_deduction'   => 'decimal:2',
        'gross_pay'         => 'decimal:2',
        'net_pay'           => 'decimal:2',
        'paid_at'           => 'date',
        'breakdown'         => 'array',
    ];

    public function payrollRun(): BelongsTo { return $this->belongsTo(PayrollRun::class); }
    public function staff(): BelongsTo      { return $this->belongsTo(Staff::class); }
}
