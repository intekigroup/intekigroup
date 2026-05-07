<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LoanRepayment;
use App\Models\PayrollRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PnLService
{
    /**
     * Build a monthly P&L for a brand (or all brands when null).
     *
     * @return array{
     *   months:array<string>,             // 'YYYY-MM' keys
     *   month_labels:array<string>,       // human labels
     *   rows:Collection<int, array{
     *     label:string, kind:string, color:string,
     *     by_month:array<string,float>, total:float, drill:?string
     *   }>,
     *   totals:array<string,float>,       // grand totals per month + 'all'
     *   net_by_month:array<string,float>, // revenue - all costs per month
     *   net_total:float
     * }
     */
    public function build(\DateTimeInterface $from, \DateTimeInterface $to, ?int $brandId = null): array
    {
        $from = Carbon::parse($from->format('Y-m-d'))->startOfMonth();
        $to   = Carbon::parse($to->format('Y-m-d'))->endOfMonth();

        // Build month axis
        $months = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $months[$cursor->format('Y-m')] = $cursor->format('M Y');
            $cursor->addMonth();
        }
        $monthKeys   = array_keys($months);
        $monthLabels = array_values($months);

        // Helper to bucket an Eloquent rowset by 'YYYY-MM' month from a date column.
        $bucket = fn (string $sumExpr, $rows, string $monthCol) => collect($rows)->reduce(function ($acc, $r) use ($sumExpr, $monthCol) {
            $acc[$r->{$monthCol}] = ($acc[$r->{$monthCol}] ?? 0) + (float) $r->{$sumExpr};
            return $acc;
        }, []);

        // 1. Revenue (positive)
        $revRows = Invoice::query()
            ->whereNotIn('status', ['cancelled','refunded','written_off','converted'])
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select($this->monthSelect('invoice_date', 'ym'), DB::raw('SUM(grand_total) as total'))
            ->groupBy('ym')->get();
        $revenueByMonth = $bucket('total', $revRows, 'ym');

        // 2. Expenses grouped by expense_categories.group
        $expRows = Expense::query()
            ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->whereBetween('expenses.expense_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotIn('expenses.expense_type', ['recurring']) // recurring is allocation, captured directly
            ->when($brandId, fn ($q) => $q->where('expenses.brand_id', $brandId))
            ->select(
                $this->monthSelect('expenses.expense_date', 'ym'),
                DB::raw("COALESCE(expense_categories.`group`, 'uncategorised') as cat_group"),
                DB::raw('SUM(expenses.amount) as total'),
            )
            ->groupBy('ym','cat_group')
            ->get();
        $expenseByGroupMonth = collect($expRows)->groupBy('cat_group')->map(function ($rows) {
            return $rows->mapWithKeys(fn ($r) => [$r->ym => (float) $r->total])->all();
        });

        // 3. Payroll
        $payrollRows = PayrollRun::query()
            ->whereBetween('period_month', [$from->toDateString(), $to->toDateString()])
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select($this->monthSelect('period_month', 'ym'), DB::raw('SUM(net_total) as total'))
            ->groupBy('ym')->get();
        $payrollByMonth = $bucket('total', $payrollRows, 'ym');

        // 4. Loan interest paid (real interest expense; principal is balance-sheet not P&L)
        $loanRows = LoanRepayment::query()
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('loan', function ($q) use ($brandId) {
                if ($brandId) $q->where('brand_id', $brandId);
            })
            ->select($this->monthSelect('payment_date', 'ym'), DB::raw('SUM(interest_paid) as total'))
            ->groupBy('ym')->get();
        $loanInterestByMonth = $bucket('total', $loanRows, 'ym');

        // Compose rows
        $rows = collect();
        $rows->push([
            'label'    => 'Revenue (invoiced)',
            'kind'     => 'revenue',
            'color'    => 'text-emerald-700',
            'by_month' => $this->fillRow($monthKeys, $revenueByMonth),
            'total'    => array_sum($revenueByMonth),
            'drill'    => route('reports.sales'),
        ]);

        // Expense groups — alphabetic for stable ordering
        $expenseGroups = $expenseByGroupMonth->keys()->sort()->values();
        $totalExpensesByMonth = array_fill_keys($monthKeys, 0.0);
        foreach ($expenseGroups as $group) {
            $byMonth = $expenseByGroupMonth->get($group, []);
            foreach ($byMonth as $ym => $v) $totalExpensesByMonth[$ym] = ($totalExpensesByMonth[$ym] ?? 0) + (float) $v;
            $rows->push([
                'label'    => 'Expense · ' . ucwords(str_replace('_', ' ', $group)),
                'kind'     => 'expense',
                'color'    => 'text-amber-700',
                'by_month' => $this->fillRow($monthKeys, $byMonth),
                'total'    => array_sum($byMonth),
                'drill'    => route('reports.expenses'),
            ]);
        }

        $rows->push([
            'label'    => 'Payroll (net)',
            'kind'     => 'payroll',
            'color'    => 'text-violet-700',
            'by_month' => $this->fillRow($monthKeys, $payrollByMonth),
            'total'    => array_sum($payrollByMonth),
            'drill'    => route('reports.payroll'),
        ]);

        $rows->push([
            'label'    => 'Loan interest',
            'kind'     => 'finance',
            'color'    => 'text-red-700',
            'by_month' => $this->fillRow($monthKeys, $loanInterestByMonth),
            'total'    => array_sum($loanInterestByMonth),
            'drill'    => route('loans.index'),
        ]);

        // Net = revenue - expenses - payroll - loan interest, per month
        $netByMonth = [];
        foreach ($monthKeys as $ym) {
            $netByMonth[$ym] = round(
                ($revenueByMonth[$ym] ?? 0)
                - ($totalExpensesByMonth[$ym] ?? 0)
                - ($payrollByMonth[$ym] ?? 0)
                - ($loanInterestByMonth[$ym] ?? 0),
                2
            );
        }

        return [
            'months'        => $monthKeys,
            'month_labels'  => $monthLabels,
            'rows'          => $rows,
            'totals'        => [
                'revenue'        => array_sum($revenueByMonth),
                'expenses'       => array_sum($totalExpensesByMonth),
                'payroll'        => array_sum($payrollByMonth),
                'loan_interest'  => array_sum($loanInterestByMonth),
            ],
            'net_by_month'  => $netByMonth,
            'net_total'     => array_sum($netByMonth),
        ];
    }

    private function fillRow(array $monthKeys, array $sparse): array
    {
        $out = [];
        foreach ($monthKeys as $ym) $out[$ym] = (float) ($sparse[$ym] ?? 0);
        return $out;
    }

    private function monthSelect(string $column, string $alias): \Illuminate\Contracts\Database\Query\Expression
    {
        $wrapped = DB::getQueryGrammar()->wrap($column);
        $expr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$wrapped})"
            : "DATE_FORMAT({$wrapped}, '%Y-%m')";

        return DB::raw("{$expr} as {$alias}");
    }
}
