<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRepayment extends Model
{
    protected $fillable = [
        'number', 'loan_id', 'user_id', 'expense_id',
        'payment_date', 'amount', 'principal_paid', 'interest_paid',
        'method', 'reference', 'notes',
    ];

    protected $casts = [
        'payment_date'   => 'date',
        'amount'         => 'decimal:2',
        'principal_paid' => 'decimal:2',
        'interest_paid'  => 'decimal:2',
    ];

    public function loan(): BelongsTo    { return $this->belongsTo(Loan::class); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function expense(): BelongsTo { return $this->belongsTo(Expense::class); }
}
