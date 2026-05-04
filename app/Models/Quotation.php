<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'client_id', 'lead_id',
        'prepared_by_id', 'approved_by_id',
        'quotation_date', 'valid_until', 'currency',
        'subtotal', 'discount_total', 'tax_total', 'grand_total',
        'terms', 'notes', 'status', 'approved_at', 'sent_at',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until'    => 'date',
        'approved_at'    => 'datetime',
        'sent_at'        => 'datetime',
        'subtotal'       => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total'      => 'decimal:2',
        'grand_total'    => 'decimal:2',
    ];

    public function brand(): BelongsTo      { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo     { return $this->belongsTo(Client::class); }
    public function lead(): BelongsTo       { return $this->belongsTo(Lead::class); }
    public function items(): HasMany        { return $this->hasMany(QuotationItem::class); }
    public function preparedBy(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by_id'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by_id'); }
}
