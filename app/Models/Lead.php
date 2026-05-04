<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected static function booted(): void
    {
        static::saving(function (self $m) {
            $m->phone_normalized = Client::normalizePhone($m->phone) ?? Client::normalizePhone($m->whatsapp);
        });
    }

    protected $fillable = [
        'lead_code', 'brand_id', 'client_id', 'service_id', 'assigned_user_id',
        'name', 'phone', 'whatsapp', 'phone_normalized', 'email', 'source',
        'estimated_budget', 'priority', 'status',
        'next_followup_at', 'notes', 'lost_reason',
    ];

    protected $casts = [
        'estimated_budget' => 'decimal:2',
        'next_followup_at' => 'datetime',
    ];

    public function brand(): BelongsTo   { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo  { return $this->belongsTo(Client::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function assignedUser(): BelongsTo { return $this->belongsTo(User::class, 'assigned_user_id'); }
}
