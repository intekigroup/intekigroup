<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InviteProEvent extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $table = 'invitepro_events';

    protected $fillable = [
        'number', 'brand_id', 'client_id', 'package_id', 'operator_id',
        'name', 'event_type', 'event_date',
        'venue_name', 'region', 'venue_address', 'map_url',
        'latitude', 'longitude', 'estimated_guests', 'channels', 'status',
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'channels'   => 'array',
        'latitude'   => 'decimal:7',
        'longitude'  => 'decimal:7',
    ];

    public function brand(): BelongsTo    { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo   { return $this->belongsTo(Client::class); }
    public function package(): BelongsTo  { return $this->belongsTo(InviteProPackage::class, 'package_id'); }
    public function operator(): BelongsTo { return $this->belongsTo(User::class, 'operator_id'); }
    public function guests(): HasMany     { return $this->hasMany(InviteProGuest::class, 'event_id'); }
}
