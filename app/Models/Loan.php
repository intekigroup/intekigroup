<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'lender_supplier_id', 'lender_name', 'purpose',
        'principal', 'currency', 'interest_rate', 'interest_method',
        'tenor_months', 'start_date', 'first_repayment_date',
        'total_interest', 'total_repayable', 'paid_total', 'balance',
        'status', 'agreement_path', 'notes', 'created_by_id',
    ];

    protected $casts = [
        'start_date'           => 'date',
        'first_repayment_date' => 'date',
        'principal'            => 'decimal:2',
        'interest_rate'        => 'decimal:4',
        'total_interest'       => 'decimal:2',
        'total_repayable'      => 'decimal:2',
        'paid_total'           => 'decimal:2',
        'balance'              => 'decimal:2',
    ];

    public const METHODS = [
        'reducing' => 'Reducing balance',
        'flat'     => 'Flat (simple) interest',
        'none'     => 'No interest (principal only)',
    ];

    public const STATUSES = [
        'active'        => 'Active',
        'settled'       => 'Settled',
        'written_off'   => 'Written off',
        'restructured'  => 'Restructured',
    ];

    public function brand(): BelongsTo         { return $this->belongsTo(Brand::class); }
    public function lenderSupplier(): BelongsTo{ return $this->belongsTo(Supplier::class, 'lender_supplier_id'); }
    public function createdBy(): BelongsTo     { return $this->belongsTo(User::class, 'created_by_id'); }
    public function schedules(): HasMany       { return $this->hasMany(LoanSchedule::class)->orderBy('installment_no'); }
    public function repayments(): HasMany      { return $this->hasMany(LoanRepayment::class)->latest('payment_date'); }
}
