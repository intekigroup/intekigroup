<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'number', 'brand_id', 'client_id', 'manager_id',
        'name', 'project_type', 'start_date', 'deadline',
        'budget', 'description', 'status', 'progress',
    ];

    protected $casts = [
        'start_date' => 'date',
        'deadline'   => 'date',
        'budget'     => 'decimal:2',
        'progress'   => 'integer',
    ];

    public function brand(): BelongsTo   { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo  { return $this->belongsTo(Client::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
}
