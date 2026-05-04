<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotFlow extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id', 'name', 'trigger_keywords', 'start_step_key',
        'is_default', 'is_active', 'config',
    ];

    protected $casts = [
        'trigger_keywords' => 'array',
        'is_default'       => 'boolean',
        'is_active'        => 'boolean',
        'config'           => 'array',
    ];

    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function steps(): HasMany   { return $this->hasMany(BotStep::class, 'flow_id'); }

    public function step(string $key): ?BotStep
    {
        return $this->steps()->where('key', $key)->first();
    }
}
