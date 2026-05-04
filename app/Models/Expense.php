<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'category_id', 'supplier_id',
        'client_id', 'staff_id', 'requested_by_id', 'approved_by_id', 'paid_by_id',
        'expense_type', 'allocation_type', 'allocatable_type', 'allocatable_id',
        'expense_date', 'description',
        'amount', 'paid_amount', 'balance',
        'tax_included', 'tax_amount', 'currency',
        'payment_method', 'payment_reference', 'paid_from_account',
        'receipt_number', 'receipt_path', 'payment_date',
        'rejection_reason', 'notes',
        'status', 'approved_at',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'payment_date' => 'date',
        'approved_at'  => 'datetime',
        'tax_included' => 'boolean',
        'amount'       => 'decimal:2',
        'paid_amount'  => 'decimal:2',
        'balance'      => 'decimal:2',
        'tax_amount'   => 'decimal:2',
    ];

    public function brand(): BelongsTo       { return $this->belongsTo(Brand::class); }
    public function category(): BelongsTo    { return $this->belongsTo(ExpenseCategory::class, 'category_id'); }
    public function supplier(): BelongsTo    { return $this->belongsTo(Supplier::class); }
    public function client(): BelongsTo      { return $this->belongsTo(Client::class); }
    public function staff(): BelongsTo       { return $this->belongsTo(Staff::class); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by_id'); }
    public function approvedBy(): BelongsTo  { return $this->belongsTo(User::class, 'approved_by_id'); }
    public function paidBy(): BelongsTo      { return $this->belongsTo(User::class, 'paid_by_id'); }
    public function allocatable(): MorphTo   { return $this->morphTo(); }
    public function allocations(): HasMany   { return $this->hasMany(ExpenseAllocation::class); }
}
