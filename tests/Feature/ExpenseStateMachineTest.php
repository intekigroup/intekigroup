<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The expense approval chain is the load-bearing piece of the money-out
 * controls. We test that markPaid is gated on `approved`/`partial` so a
 * requester can't pay their own draft. The earlier bug accepted draft.
 */
class ExpenseStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private function makeExpense(string $status, Brand $brand): Expense
    {
        return Expense::create([
            'number'        => 'TEST-EXP-' . uniqid(),
            'brand_id'      => $brand->id,
            'expense_type'  => 'general',
            'expense_date'  => now()->toDateString(),
            'currency'      => 'TZS',
            'amount'        => 1000,
            'tax_included'  => false,
            'tax_amount'    => 0,
            'paid_amount'   => 0,
            'balance'       => 1000,
            'status'        => $status,
            'description'   => 'Test',
        ]);
    }

    public function test_mark_paid_rejects_draft_status(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('draft', $brand);

        $user = $this->userWithPermissions(['expense.pay'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.markPaid', $expense), [
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertSessionHas('error');

        $this->assertSame('draft', $expense->fresh()->status);
    }

    public function test_mark_paid_rejects_pending_approval_status(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('pending_approval', $brand);

        $user = $this->userWithPermissions(['expense.pay'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.markPaid', $expense), [
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertSessionHas('error');

        $this->assertSame('pending_approval', $expense->fresh()->status);
    }

    public function test_mark_paid_succeeds_from_approved_status(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('approved', $brand);

        $user = $this->userWithPermissions(['expense.pay'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.markPaid', $expense), [
                'payment_date'   => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertSessionHas('success');

        $fresh = $expense->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertEquals(0, (float) $fresh->balance);
        $this->assertEquals(1000, (float) $fresh->paid_amount);
    }

    public function test_reject_persists_reason(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('pending_approval', $brand);

        $user = $this->userWithPermissions(['expense.reject'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.reject', $expense), [
                'rejection_reason' => 'Missing receipt photo',
            ])
            ->assertSessionHas('success');

        $fresh = $expense->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Missing receipt photo', $fresh->rejection_reason);
    }
}
