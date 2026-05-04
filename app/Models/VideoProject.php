<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VideoProject extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'client_id',
        'title', 'project_type', 'shoot_date', 'location', 'package',
        'editing_deadline', 'delivery_format',
        'crew_assigned', 'equipment_needed', 'status',
    ];

    protected $casts = [
        'shoot_date'       => 'datetime',
        'editing_deadline' => 'date',
        'crew_assigned'    => 'array',
        'equipment_needed' => 'array',
    ];

    public function brand(): BelongsTo  { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
