<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExpenseAllocation extends Model
{
    protected $fillable = ['expense_id', 'allocatable_type', 'allocatable_id', 'amount', 'percentage', 'notes'];

    protected $casts = [
        'amount'     => 'decimal:2',
        'percentage' => 'decimal:2',
    ];

    public function expense(): BelongsTo  { return $this->belongsTo(Expense::class); }
    public function allocatable(): MorphTo { return $this->morphTo(); }
}
