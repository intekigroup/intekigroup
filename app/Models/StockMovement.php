<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $fillable = [
        'stock_item_id', 'user_id', 'related_type', 'related_id',
        'type', 'quantity', 'balance_after', 'unit_cost',
        'reference', 'note', 'occurred_at',
    ];

    protected $casts = [
        'occurred_at'   => 'datetime',
        'quantity'      => 'decimal:3',
        'balance_after' => 'decimal:3',
        'unit_cost'     => 'decimal:2',
    ];

    public function item(): BelongsTo    { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class); }
    public function related(): MorphTo   { return $this->morphTo(); }
}
