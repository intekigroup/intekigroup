<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes, BelongsToBrand;

    protected $fillable = [
        'brand_id', 'client_id', 'assigned_to_id', 'created_by_id',
        'related_type', 'related_id',
        'title', 'description', 'priority',
        'start_date', 'due_date', 'status', 'checklist',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date'   => 'date',
        'checklist'  => 'array',
    ];

    public function brand(): BelongsTo      { return $this->belongsTo(Brand::class); }
    public function client(): BelongsTo     { return $this->belongsTo(Client::class); }
    public function assignedTo(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to_id'); }
    public function createdBy(): BelongsTo  { return $this->belongsTo(User::class, 'created_by_id'); }
    public function related(): MorphTo      { return $this->morphTo(); }
}
