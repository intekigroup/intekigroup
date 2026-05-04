<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'brand_id', 'category_id', 'code', 'name', 'description',
        'unit', 'service_type',
        'default_price', 'cost_estimate',
        'taxable', 'tax_rate',
        'requires_project', 'requires_job_workflow', 'requires_subscription',
        'is_active',
    ];

    protected $casts = [
        'taxable'               => 'boolean',
        'requires_project'      => 'boolean',
        'requires_job_workflow' => 'boolean',
        'requires_subscription' => 'boolean',
        'is_active'             => 'boolean',
        'default_price'         => 'decimal:2',
        'cost_estimate'         => 'decimal:2',
        'tax_rate'              => 'decimal:2',
    ];

    public function brand(): BelongsTo    { return $this->belongsTo(Brand::class); }
    public function category(): BelongsTo { return $this->belongsTo(ServiceCategory::class, 'category_id'); }
}
