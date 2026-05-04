<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatementLine extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id', 'uploaded_by_id',
        'statement_date', 'value_date', 'direction',
        'amount', 'balance',
        'reference', 'counterparty', 'description',
        'raw_row', 'row_hash',
        'status', 'matched_payment_id', 'matched_at', 'matched_by_id',
    ];

    protected $casts = [
        'statement_date' => 'date',
        'value_date'     => 'date',
        'matched_at'     => 'datetime',
        'amount'         => 'decimal:2',
        'balance'        => 'decimal:2',
        'raw_row'        => 'array',
    ];

    public function brand(): BelongsTo          { return $this->belongsTo(Brand::class); }
    public function uploadedBy(): BelongsTo     { return $this->belongsTo(User::class, 'uploaded_by_id'); }
    public function matchedPayment(): BelongsTo { return $this->belongsTo(Payment::class, 'matched_payment_id'); }
    public function matchedBy(): BelongsTo      { return $this->belongsTo(User::class, 'matched_by_id'); }
}
