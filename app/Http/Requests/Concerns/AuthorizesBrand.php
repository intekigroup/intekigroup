<?php

namespace App\Http\Requests\Concerns;

use App\Scopes\BrandScope;

/**
 * Mixin for FormRequests that accept a brand_id from input. Confirms the authed
 * user actually has access to the brand they're writing to (BrandScope only filters
 * SELECT — INSERT/UPDATE need this explicit check to prevent cross-brand IDOR).
 */
trait AuthorizesBrand
{
    /** Returns false if user picks a brand they don't belong to. Null brand_id is allowed. */
    protected function userMayWriteBrand(?int $brandId): bool
    {
        $user = $this->user();
        if (! $user) return false;
        if ($brandId === null || $brandId === 0) return true;

        $allowed = BrandScope::userAllowedBrandIds($user);
        if ($allowed === null) return true;             // super role bypasses

        return in_array((int) $brandId, $allowed, true);
    }
}
