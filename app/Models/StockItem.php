<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id', 'supplier_id', 'sku', 'name', 'category', 'unit',
        'cost_price', 'on_hand', 'reorder_threshold', 'low_stock_alerted_on', 'is_active', 'notes',
    ];

    protected $casts = [
        'cost_price'           => 'decimal:2',
        'on_hand'              => 'decimal:3',
        'reorder_threshold'    => 'decimal:3',
        'low_stock_alerted_on' => 'date',
        'is_active'            => 'boolean',
    ];

    public function brand(): BelongsTo    { return $this->belongsTo(Brand::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function movements(): HasMany  { return $this->hasMany(StockMovement::class); }

    public function isLowStock(): bool
    {
        return $this->reorder_threshold > 0 && $this->on_hand <= $this->reorder_threshold;
    }
}
