<?php

namespace App\Models\Concerns;

use App\Scopes\BrandScope;
use Illuminate\Support\Facades\Auth;

trait BelongsToBrand
{
    public static function bootBelongsToBrand(): void
    {
        static::addGlobalScope(new BrandScope());

        static::creating(function ($model) {
            // Auto-fill brand_id from user's default if not provided and column exists.
            if (! array_key_exists('brand_id', $model->getAttributes())
                && in_array('brand_id', $model->getFillable(), true)
                && Auth::check()
                && Auth::user()->default_brand_id) {
                $model->brand_id = Auth::user()->default_brand_id;
            }
        });
    }
}
