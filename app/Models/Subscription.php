<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'client_id', 'service_id',
        'product', 'package', 'billing_cycle',
        'start_date', 'expiry_date',
        'setup_fee', 'subscription_fee',
        'users_allowed', 'branches_allowed', 'support_level', 'status',
    ];

    protected $casts = [
        'start_date'       => 'date',
        'expiry_date'      => 'date',
        'setup_fee'        => 'decimal:2',
        'subscription_fee' => 'decimal:2',
    ];

    public function brand(): BelongsTo   { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo  { return $this->belongsTo(Client::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
}
