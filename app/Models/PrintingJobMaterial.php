<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintingJobMaterial extends Model
{
    protected $fillable = [
        'printing_job_id', 'stock_item_id',
        'quantity_planned', 'quantity_consumed',
        'consumed_at', 'consumed_by_id', 'note',
    ];

    protected $casts = [
        'quantity_planned'  => 'decimal:3',
        'quantity_consumed' => 'decimal:3',
        'consumed_at'       => 'datetime',
    ];

    public function job(): BelongsTo        { return $this->belongsTo(PrintingJob::class, 'printing_job_id'); }
    public function item(): BelongsTo       { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
    public function consumedBy(): BelongsTo { return $this->belongsTo(User::class, 'consumed_by_id'); }
}
