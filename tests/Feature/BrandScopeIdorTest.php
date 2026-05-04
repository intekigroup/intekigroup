<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cross-brand IDOR test: a user belonging to brand A must not be able to
 * POST /leads with brand_id=B. The FormRequest.authorize() trait check is
 * the load-bearing piece — this test exercises the full HTTP pipeline.
 */
class BrandScopeIdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_create_lead_for_brand_they_dont_belong_to(): void
    {
        $allowed   = Brand::factory()->create();
        $forbidden = Brand::factory()->create();

        $user = $this->userWithPermissions(['lead.create', 'lead.view'], $allowed);

        $this->actingAs($user)
            ->post(route('leads.store'), [
                'brand_id'  => $forbidden->id, // Wrong brand!
                'name'      => 'Test Lead',
                'phone'     => '+255700000001',
                'priority'  => 'normal',
                'status'    => 'new',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('leads', ['brand_id' => $forbidden->id]);
    }

    public function test_user_can_create_lead_for_their_own_brand(): void
    {
        $allowed = Brand::factory()->create();

        $user = $this->userWithPermissions(['lead.create', 'lead.view'], $allowed);

        $this->actingAs($user)
            ->post(route('leads.store'), [
                'brand_id'  => $allowed->id,
                'name'      => 'Real Lead',
                'phone'     => '+255700000002',
                'priority'  => 'normal',
                'status'    => 'new',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'brand_id' => $allowed->id,
            'name'     => 'Real Lead',
        ]);
    }
}
