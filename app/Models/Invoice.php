<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (empty($m->public_token)) $m->public_token = (string) Str::ulid();
        });
    }

    protected $fillable = [
        'number', 'public_token', 'invoice_type',
        'brand_id', 'client_id', 'quotation_id', 'source_proforma_id',
        'prepared_by_id', 'approved_by_id',
        'allocation_type', 'allocatable_type', 'allocatable_id',
        'invoice_date', 'due_date', 'currency',
        'subtotal', 'discount_total', 'tax_total', 'grand_total',
        'paid_total', 'balance', 'required_advance',
        'terms', 'notes', 'payment_instructions', 'cancel_reason',
        'status', 'sent_at', 'approved_at',
    ];

    protected $casts = [
        'invoice_date'     => 'date',
        'due_date'         => 'date',
        'sent_at'          => 'datetime',
        'approved_at'      => 'datetime',
        'subtotal'         => 'decimal:2',
        'discount_total'   => 'decimal:2',
        'tax_total'        => 'decimal:2',
        'grand_total'      => 'decimal:2',
        'paid_total'       => 'decimal:2',
        'balance'          => 'decimal:2',
        'required_advance' => 'decimal:2',
    ];

    public function brand(): BelongsTo      { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo     { return $this->belongsTo(Client::class); }
    public function quotation(): BelongsTo  { return $this->belongsTo(Quotation::class); }
    public function sourceProforma(): BelongsTo { return $this->belongsTo(Invoice::class, 'source_proforma_id'); }
    public function taxInvoice(): HasMany   { return $this->hasMany(Invoice::class, 'source_proforma_id'); }
    public function items(): HasMany        { return $this->hasMany(InvoiceItem::class); }
    public function payments(): HasMany     { return $this->hasMany(Payment::class); }
    public function receipts(): HasMany     { return $this->hasMany(Receipt::class); }
    public function preparedBy(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by_id'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_id'); }
    public function allocatable(): MorphTo  { return $this->morphTo(); }
}
