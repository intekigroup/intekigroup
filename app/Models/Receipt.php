<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Receipt extends Model
{
    use BelongsToBrand, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            if (empty($m->public_token)) $m->public_token = (string) Str::ulid();
        });
    }

    protected $fillable = [
        'number', 'public_token', 'payment_id', 'invoice_id', 'client_id', 'brand_id',
        'receipt_date', 'amount', 'status',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount'       => 'decimal:2',
    ];

    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function client(): BelongsTo  { return $this->belongsTo(Client::class); }
    public function brand(): BelongsTo   { return $this->belongsTo(Brand::class); }
}
