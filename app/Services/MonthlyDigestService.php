<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MonthlyDigestService
{
    public function __construct(private PnLService $pnl) {}

    /**
     * @return array{
     *   month_label:string, from:string, to:string,
     *   pnl:array, kpis:array, top_clients:array, top_expense_groups:array, overdue_ar:array
     * }
     */
    public function build(?Carbon $monthStart = null): array
    {
        $monthStart = ($monthStart ?? Carbon::today()->subMonthNoOverflow())->copy()->startOfMonth();
        $monthEnd   = $monthStart->copy()->endOfMonth();

        $pnl = $this->pnl->build($monthStart, $monthEnd);

        $kpis = [
            'invoices_issued'   => Invoice::query()->whereBetween('invoice_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->count(),
            'payments_received' => Payment::query()->where('status', 'confirmed')->whereBetween('payment_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->count(),
            'cash_in'           => (float) Payment::query()->where('status', 'confirmed')->whereBetween('payment_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->sum('amount'),
            'overdue_count'     => Invoice::query()->where('status', 'overdue')->count(),
            'overdue_amount'    => (float) Invoice::query()->where('status', 'overdue')->sum('balance'),
        ];

        $topClients = Invoice::query()
            ->whereBetween('invoice_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->whereNotIn('status', ['cancelled','refunded','written_off','converted'])
            ->select('client_id', DB::raw('SUM(grand_total) as revenue'), DB::raw('COUNT(*) as count'))
            ->groupBy('client_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->with('client:id,name')
            ->get()
            ->map(fn ($r) => [
                'client'  => $r->client?->name ?? '—',
                'revenue' => (float) $r->revenue,
                'count'   => (int) $r->count,
            ])->all();

        $topExpenseGroups = Expense::query()
            ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->whereBetween('expenses.expense_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->select(DB::raw("COALESCE(expense_categories.`group`, 'uncategorised') as cat_group"),
                     DB::raw('SUM(expenses.amount) as total'))
            ->groupBy('cat_group')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'group' => $r->cat_group,
                'total' => (float) $r->total,
            ])->all();

        $overdueAR = Invoice::query()
            ->where('status', 'overdue')
            ->where('balance', '>', 0)
            ->orderBy('due_date')
            ->limit(10)
            ->with(['client:id,name', 'brand:id,name'])
            ->get(['id','number','brand_id','client_id','due_date','balance'])
            ->map(fn ($i) => [
                'number'  => $i->number,
                'client'  => $i->client?->name ?? '—',
                'brand'   => $i->brand?->name ?? '—',
                'due'     => $i->due_date?->toDateString(),
                'balance' => (float) $i->balance,
            ])->all();

        return [
            'month_label'        => $monthStart->format('F Y'),
            'from'               => $monthStart->toDateString(),
            'to'                 => $monthEnd->toDateString(),
            'pnl'                => $pnl,
            'kpis'               => $kpis,
            'top_clients'        => $topClients,
            'top_expense_groups' => $topExpenseGroups,
            'overdue_ar'         => $overdueAR,
        ];
    }
}
