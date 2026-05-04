<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value'];

    protected $casts = [
        'value' => 'array',
    ];

    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        $row = static::where('group', $group)->where('key', $key)->first();
        return $row?->value ?? $default;
    }

    public static function put(string $group, string $key, mixed $value): self
    {
        return static::updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value]
        );
    }
}
