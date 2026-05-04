<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Expense;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * When a payroll run is paid, the system must post a corresponding paid
 * Expense so the money-out shows up in cashflow / P&L. This pins the
 * single-brand path: one Expense, status=paid, amount=net_total.
 */
class PayrollExpensePostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_payAll_posts_an_expense_for_net_total(): void
    {
        $brand = Brand::factory()->create();
        $staff = Staff::factory()->create();

        $run = PayrollRun::create([
            'number'         => 'PAY-T-' . uniqid(),
            'period_month'   => now()->startOfMonth()->toDateString(),
            'brand_id'       => $brand->id,
            'status'         => 'approved',
            'gross_total'    => 1500,
            'deduction_total'=> 500,
            'net_total'      => 1000,
            'is_locked'      => false,
        ]);

        PayrollLine::create([
            'payroll_run_id'    => $run->id,
            'staff_id'          => $staff->id,
            'basic_salary'      => 1500,
            'allowances'        => 0,
            'overtime'          => 0,
            'commission'        => 0,
            'bonus'             => 0,
            'advance_deduction' => 500,
            'absence_deduction' => 0,
            'other_deduction'   => 0,
            'gross_pay'         => 1500,
            'net_pay'           => 1000,
            'payment_method'    => 'bank',
            'status'            => 'draft',
        ]);

        $user = $this->userWithPermissions(['payroll.pay', 'payroll.view'], $brand);

        $this->actingAs($user)
            ->post(route('payroll.payAll', $run))
            ->assertSessionHas('success');

        $fresh = $run->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertTrue((bool) $fresh->is_locked);

        $expense = Expense::where('payment_reference', $run->number)->first();
        $this->assertNotNull($expense, 'payAll must post an Expense for the net total');
        $this->assertSame('paid', $expense->status);
        $this->assertSame('staff', $expense->expense_type);
        $this->assertEquals(1000, (float) $expense->amount);
        $this->assertEquals(1000, (float) $expense->paid_amount);
        $this->assertEquals(0, (float) $expense->balance);
        $this->assertSame($brand->id, $expense->brand_id);
    }

    public function test_payAll_rejects_unapproved_run(): void
    {
        $brand = Brand::factory()->create();

        $run = PayrollRun::create([
            'number'        => 'PAY-T-' . uniqid(),
            'period_month'  => now()->startOfMonth()->toDateString(),
            'brand_id'      => $brand->id,
            'status'        => 'draft',
            'gross_total'   => 0,
            'net_total'     => 0,
            'is_locked'     => false,
        ]);

        $user = $this->userWithPermissions(['payroll.pay', 'payroll.view'], $brand);

        $this->actingAs($user)
            ->post(route('payroll.payAll', $run))
            ->assertSessionHas('error');

        $this->assertSame('draft', $run->fresh()->status);
        $this->assertSame(0, Expense::where('payment_reference', $run->number)->count());
    }
}
