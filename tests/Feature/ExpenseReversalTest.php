<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseReversalTest extends TestCase
{
    use RefreshDatabase;

    private function makeExpense(string $status, Brand $brand, float $amount = 1000): Expense
    {
        $paid = $status === 'paid' ? $amount : 0;
        return Expense::create([
            'number'        => 'TEST-EXP-' . uniqid(),
            'brand_id'      => $brand->id,
            'expense_type'  => 'general',
            'expense_date'  => now()->toDateString(),
            'currency'      => 'TZS',
            'amount'        => $amount,
            'tax_included'  => false,
            'tax_amount'    => 0,
            'paid_amount'   => $paid,
            'balance'       => $amount - $paid,
            'status'        => $status,
            'description'   => 'Test',
        ]);
    }

    public function test_cancel_requires_reason(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('pending_approval', $brand);
        $user = $this->userWithPermissions(['expense.reject'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.cancel', $expense), [])
            ->assertSessionHasErrors('cancel_reason');
    }

    public function test_cancel_blocks_paid_expense(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('paid', $brand);
        $user = $this->userWithPermissions(['expense.reject'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.cancel', $expense), ['cancel_reason' => 'Test'])
            ->assertSessionHas('error');

        $this->assertSame('paid', $expense->fresh()->status);
    }

    public function test_cancel_succeeds_from_pending(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('pending_approval', $brand);
        $user = $this->userWithPermissions(['expense.reject'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.cancel', $expense), ['cancel_reason' => 'Duplicate entry'])
            ->assertSessionHas('success');

        $fresh = $expense->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertSame('Duplicate entry', $fresh->rejection_reason);
    }

    public function test_reverse_only_works_on_paid_expense(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('approved', $brand);
        $user = $this->userWithPermissions(['expense.pay'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.reverse', $expense), ['reverse_reason' => 'Wrong supplier'])
            ->assertSessionHas('error');

        $this->assertSame('approved', $expense->fresh()->status);
    }

    public function test_reverse_zeroes_paid_and_restores_balance(): void
    {
        $brand = Brand::factory()->create();
        $expense = $this->makeExpense('paid', $brand, 5000);
        $user = $this->userWithPermissions(['expense.pay'], $brand);

        $this->actingAs($user)
            ->post(route('expenses.reverse', $expense), ['reverse_reason' => 'Wrong supplier'])
            ->assertSessionHas('success');

        $fresh = $expense->fresh();
        $this->assertSame('reversed', $fresh->status);
        $this->assertEquals(0, (float) $fresh->paid_amount);
        $this->assertEquals(5000, (float) $fresh->balance);
        $this->assertSame('Wrong supplier', $fresh->rejection_reason);
    }
}
