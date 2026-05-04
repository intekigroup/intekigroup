<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use BelongsToBrand, SoftDeletes;

    protected $fillable = [
        'number', 'invoice_id', 'client_id', 'brand_id',
        'received_by_id', 'payment_date', 'method', 'reference',
        'amount', 'proof_path', 'notes',
        'bank_statement_line_id', 'reconciled_at',
        'status', 'source', 'reviewed_by_id', 'reviewed_at', 'rejection_reason',
    ];

    protected $casts = [
        'payment_date'  => 'date',
        'amount'        => 'decimal:2',
        'reconciled_at' => 'datetime',
        'reviewed_at'   => 'datetime',
    ];

    public function invoice(): BelongsTo  { return $this->belongsTo(Invoice::class); }
    public function client(): BelongsTo   { return $this->belongsTo(Client::class); }
    public function brand(): BelongsTo    { return $this->belongsTo(Brand::class); }
    public function receipt(): HasOne     { return $this->hasOne(Receipt::class); }
    public function bankLine(): BelongsTo { return $this->belongsTo(BankStatementLine::class, 'bank_statement_line_id'); }
}
