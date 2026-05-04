<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Models\StaffAdvance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Leave + advance rejections were silent before — no reason captured.
 * These tests pin: rejection requires a reason, reason persists, status flips.
 */
class LeaveAndAdvanceRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_reject_requires_reason(): void
    {
        $staff = Staff::factory()->create();
        $leave = LeaveRequest::create([
            'staff_id'   => $staff->id,
            'leave_type' => 'annual',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDay()->toDateString(),
            'total_days' => 2,
            'reason'     => 'Family event',
            'status'     => 'pending',
        ]);

        $user = $this->userWithPermissions(['leave.reject']);

        $this->actingAs($user)
            ->post(route('hrm.leaves.reject', $leave), [])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_leave_reject_persists_reason_and_flips_status(): void
    {
        $staff = Staff::factory()->create();
        $leave = LeaveRequest::create([
            'staff_id'   => $staff->id,
            'leave_type' => 'annual',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDay()->toDateString(),
            'total_days' => 2,
            'reason'     => 'Family event',
            'status'     => 'pending',
        ]);

        $user = $this->userWithPermissions(['leave.reject']);

        $this->actingAs($user)
            ->post(route('hrm.leaves.reject', $leave), [
                'rejection_reason' => 'Conflicts with project deadline',
            ])
            ->assertSessionHas('success');

        $fresh = $leave->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Conflicts with project deadline', $fresh->rejection_reason);
        $this->assertNotNull($fresh->approved_by_id);
        $this->assertNotNull($fresh->decided_at);
    }

    public function test_already_rejected_leave_cannot_be_rejected_again(): void
    {
        $staff = Staff::factory()->create();
        $leave = LeaveRequest::create([
            'staff_id'   => $staff->id,
            'leave_type' => 'annual',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDay()->toDateString(),
            'total_days' => 2,
            'reason'     => 'Family event',
            'status'     => 'rejected',
        ]);

        $user = $this->userWithPermissions(['leave.reject']);

        $this->actingAs($user)
            ->post(route('hrm.leaves.reject', $leave), [
                'rejection_reason' => 'Trying to reject twice',
            ])
            ->assertSessionHas('error');
    }

    public function test_advance_reject_persists_reason(): void
    {
        $staff = Staff::factory()->create();
        $advance = StaffAdvance::create([
            'number'             => 'ADV-T-' . uniqid(),
            'staff_id'           => $staff->id,
            'amount'             => 50000,
            'reason'             => 'Medical',
            'deduction_method'   => 'once',
            'deduction_month'    => now()->addMonth()->startOfMonth()->toDateString(),
            'paid_amount'        => 0,
            'outstanding'        => 50000,
            'status'             => 'pending',
        ]);

        $user = $this->userWithPermissions(['advance.approve']);

        $this->actingAs($user)
            ->post(route('hrm.advances.reject', $advance), [
                'rejection_reason' => 'Cash flow constraint this month',
            ])
            ->assertSessionHas('success');

        $fresh = $advance->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Cash flow constraint this month', $fresh->rejection_reason);
    }
}
