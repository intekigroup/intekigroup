<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanSchedule extends Model
{
    protected $fillable = [
        'loan_id', 'installment_no', 'due_date',
        'principal_due', 'interest_due', 'total_due',
        'principal_paid', 'interest_paid', 'paid_amount', 'paid_at', 'status',
    ];

    protected $casts = [
        'due_date'       => 'date',
        'paid_at'        => 'date',
        'principal_due'  => 'decimal:2',
        'interest_due'   => 'decimal:2',
        'total_due'      => 'decimal:2',
        'principal_paid' => 'decimal:2',
        'interest_paid'  => 'decimal:2',
        'paid_amount'    => 'decimal:2',
    ];

    public function loan(): BelongsTo { return $this->belongsTo(Loan::class); }
}
