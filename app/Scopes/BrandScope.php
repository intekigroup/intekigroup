<?php

namespace App\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class BrandScope implements Scope
{
    /** Roles that bypass brand membership checks. */
    public const SUPER_ROLES = ['Super Admin', 'CEO', 'General Manager'];

    public function apply(Builder $builder, Model $model): void
    {
        $brandIds = self::activeBrandIds();
        if ($brandIds === null) {
            return; // no scoping — super-role with no active brand chosen
        }

        $column = $model->getTable() . '.brand_id';

        $builder->where(function (Builder $q) use ($column, $brandIds) {
            $q->whereNull($column);
            if (! empty($brandIds)) {
                $q->orWhereIn($column, $brandIds);
            }
        });
    }

    /**
     * The set of brand IDs the current request should be limited to.
     * - null   → no scoping (super role + no session pin)
     * - []     → only un-branded records (user has no brands assigned)
     * - [...]  → those specific brand IDs
     */
    public static function activeBrandIds(): ?array
    {
        if (app()->runningInConsole()) return null;
        $user = Auth::user();
        if (! $user) return null;

        $allowed = self::userAllowedBrandIds($user);
        $pinned  = Session::get('active_brand_id');

        if ($allowed === null) {
            // Super role: no membership filter. Apply pin if set.
            return $pinned ? [(int) $pinned] : null;
        }

        if (! $pinned) {
            return $allowed;
        }

        $pinned = (int) $pinned;
        return in_array($pinned, $allowed, true) ? [$pinned] : $allowed;
    }

    /**
     * The brand IDs a user can ever see.
     * Returns null for super roles (means "all brands, no membership filter").
     */
    public static function userAllowedBrandIds(?User $user): ?array
    {
        if (! $user) return [];
        foreach (self::SUPER_ROLES as $role) {
            if ($user->hasRole($role)) return null;
        }
        if (! isset($user->_brand_scope_ids)) {
            $user->_brand_scope_ids = $user->brands()->pluck('brands.id')->all();
        }
        return $user->_brand_scope_ids;
    }
}
