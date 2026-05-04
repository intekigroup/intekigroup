<?php

namespace Tests\Unit;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The `AuthorizesBrand` trait is the only thing standing between users and
 * cross-brand IDOR on writes. These tests pin its three branches:
 *   1. Null brand_id → always allowed
 *   2. Super role → always allowed
 *   3. Regular user → only allowed if brand_id is in their `brands` pivot
 */
class AuthorizesBrandTest extends TestCase
{
    use RefreshDatabase;

    private function trait(?User $user): object
    {
        return new class($user) {
            use AuthorizesBrand;
            public function __construct(private ?User $user) {}
            public function user(): ?User { return $this->user; }
            public function check(?int $brandId): bool { return $this->userMayWriteBrand($brandId); }
        };
    }

    public function test_null_user_is_rejected(): void
    {
        $this->assertFalse($this->trait(null)->check(1));
    }

    public function test_null_brand_id_is_allowed(): void
    {
        $user = User::factory()->create();
        $this->assertTrue($this->trait($user)->check(null));
        $this->assertTrue($this->trait($user)->check(0));
    }

    public function test_super_role_bypasses_scope(): void
    {
        Role::findOrCreate('Super Admin', 'web');
        $brand = Brand::factory()->create();
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $this->assertTrue($this->trait($user)->check($brand->id));
    }

    public function test_regular_user_rejected_for_unallowed_brand(): void
    {
        $allowed = Brand::factory()->create();
        $forbidden = Brand::factory()->create();

        $user = User::factory()->create();
        $user->brands()->attach($allowed->id);

        $this->assertTrue($this->trait($user)->check($allowed->id));
        $this->assertFalse($this->trait($user)->check($forbidden->id));
    }
}
