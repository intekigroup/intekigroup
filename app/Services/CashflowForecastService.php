<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LoanSchedule;
use App\Models\PayrollRun;
use App\Models\RecurringExpense;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CashflowForecastService
{
    /**
     * Build a forecast covering [from, to].
     *
     * @return array{
     *   from:string, to:string,
     *   opening_balance:float,
     *   events:Collection,
     *   by_day:Collection,
     *   by_week:Collection,
     *   totals:array{in:float,out:float,net:float,lowest:float,lowest_day:?string}
     * }
     */
    public function build(\DateTimeInterface $from, \DateTimeInterface $to, ?int $brandId = null, float $opening = 0.0): array
    {
        $from   = Carbon::parse($from->format('Y-m-d'));
        $to     = Carbon::parse($to->format('Y-m-d'));
        $events = collect();

        // Inflows: outstanding invoices expected on/before their due_date.
        $invoices = Invoice::query()
            ->where('balance', '>', 0)
            ->whereNotIn('status', ['cancelled','refunded','written_off'])
            ->whereDate('due_date', '>=', $from->toDateString())
            ->whereDate('due_date', '<=', $to->toDateString())
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->with(['brand:id,name,color', 'client:id,name'])
            ->get(['id','number','brand_id','client_id','due_date','grand_total','balance','status']);
        foreach ($invoices as $inv) {
            $events->push([
                'date'      => $inv->due_date->toDateString(),
                'direction' => 'in',
                'kind'      => 'invoice',
                'label'     => 'Invoice ' . $inv->number . ' · ' . ($inv->client?->name ?? '—'),
                'amount'    => (float) $inv->balance,
                'brand'     => $inv->brand?->name,
                'meta'      => 'status: ' . $inv->status,
                'route'     => 'invoices.show',
                'route_id'  => $inv->id,
            ]);
        }

        // Outflows — loan schedules
        $schedules = LoanSchedule::query()
            ->whereIn('status', ['pending','partial','overdue'])
            ->whereDate('due_date', '>=', $from->toDateString())
            ->whereDate('due_date', '<=', $to->toDateString())
            ->whereHas('loan', function ($q) use ($brandId) {
                if ($brandId) $q->where('brand_id', $brandId);
            })
            ->with('loan:id,number,brand_id,lender_name')
            ->get();
        foreach ($schedules as $s) {
            $remaining = max(0, (float) $s->total_due - (float) $s->paid_amount);
            if ($remaining <= 0) continue;
            $events->push([
                'date'      => $s->due_date->toDateString(),
                'direction' => 'out',
                'kind'      => 'loan',
                'label'     => 'Loan ' . $s->loan->number . ' · installment #' . $s->installment_no . ' · ' . $s->loan->lender_name,
                'amount'    => $remaining,
                'brand'     => null,
                'meta'      => 'P: ' . number_format((float) $s->principal_due, 0) . ' / I: ' . number_format((float) $s->interest_due, 0),
                'route'     => 'loans.show',
                'route_id'  => $s->loan_id,
            ]);
        }

        // Outflows — recurring expenses (project the next runs that fall in the window)
        $recurring = RecurringExpense::query()
            ->where('is_active', true)
            ->where(function ($q) use ($to) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $to->toDateString());
            })
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->get();
        foreach ($recurring as $r) {
            if (! $r->next_run_at) continue;
            $when = Carbon::parse($r->next_run_at);
            $iter = 0;
            while ($when->lte($to) && $iter < 24) {
                if ($when->gte($from)) {
                    $events->push([
                        'date'      => $when->toDateString(),
                        'direction' => 'out',
                        'kind'      => 'recurring',
                        'label'     => $r->name . ' (recurring · ' . $r->frequency . ')',
                        'amount'    => (float) $r->amount,
                        'brand'     => $r->brand?->name,
                        'meta'      => $r->auto_create ? 'auto' : 'manual',
                        'route'     => 'recurring-expenses.index',
                        'route_id'  => null,
                    ]);
                }
                $when = $r->computeNextRun($when);
                $iter++;
            }
        }

        // Outflows — pending/approved payroll runs whose period_month is in window
        $payroll = PayrollRun::query()
            ->whereIn('status', ['draft','pending_approval','approved','partial'])
            ->whereDate('period_month', '>=', $from->copy()->startOfMonth()->toDateString())
            ->whereDate('period_month', '<=', $to->toDateString())
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->with('brand:id,name')
            ->get();
        foreach ($payroll as $p) {
            // Use payment_date if set, else end of period_month.
            $when = $p->payment_date ? Carbon::parse($p->payment_date) : Carbon::parse($p->period_month)->endOfMonth();
            if ($when->lt($from) || $when->gt($to)) continue;
            $remaining = max(0, (float) $p->net_total);
            if ($remaining <= 0) continue;
            $events->push([
                'date'      => $when->toDateString(),
                'direction' => 'out',
                'kind'      => 'payroll',
                'label'     => 'Payroll ' . $p->number . ' · ' . Carbon::parse($p->period_month)->format('M Y'),
                'amount'    => $remaining,
                'brand'     => $p->brand?->name,
                'meta'      => 'status: ' . $p->status,
                'route'     => 'payroll.show',
                'route_id'  => $p->id,
            ]);
        }

        // Outflows — already approved expenses awaiting payment (outflow on expense_date or today, whichever later)
        $pendingExpenses = Expense::query()
            ->whereIn('status', ['approved','partial'])
            ->where('balance', '>', 0)
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->whereDate('expense_date', '>=', $from->copy()->subDays(60)->toDateString())
            ->with('brand:id,name')
            ->get(['id','number','brand_id','expense_date','balance','description','status']);
        foreach ($pendingExpenses as $e) {
            $when = Carbon::parse($e->expense_date);
            if ($when->lt($from)) $when = $from->copy(); // assume "soon"
            if ($when->gt($to)) continue;
            $events->push([
                'date'      => $when->toDateString(),
                'direction' => 'out',
                'kind'      => 'expense',
                'label'     => 'Expense ' . $e->number . ' · ' . substr((string) $e->description, 0, 60),
                'amount'    => (float) $e->balance,
                'brand'     => $e->brand?->name,
                'meta'      => 'status: ' . $e->status,
                'route'     => 'expenses.show',
                'route_id'  => $e->id,
            ]);
        }

        $events = $events->sortBy(['date', 'direction'])->values();

        // Per-day rollup with running balance
        $byDay = collect();
        $running = $opening;
        $lowest  = $opening;
        $lowestDay = null;

        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $key = $cursor->toDateString();
            $dayEvents = $events->where('date', $key);
            $in  = (float) $dayEvents->where('direction', 'in')->sum('amount');
            $out = (float) $dayEvents->where('direction', 'out')->sum('amount');
            $running = round($running + $in - $out, 2);
            if ($running < $lowest) { $lowest = $running; $lowestDay = $key; }
            $byDay->push([
                'date'    => $key,
                'in'      => $in,
                'out'     => $out,
                'net'     => round($in - $out, 2),
                'running' => $running,
            ]);
            $cursor->addDay();
        }

        // Per-week rollup (ISO week)
        $byWeek = $byDay->groupBy(fn ($d) => Carbon::parse($d['date'])->format('o-W'))->map(function ($rows, $key) {
            $first = Carbon::parse($rows->first()['date'])->startOfWeek();
            return [
                'week'  => $key,
                'start' => $first->toDateString(),
                'in'    => (float) $rows->sum('in'),
                'out'   => (float) $rows->sum('out'),
                'net'   => (float) $rows->sum('net'),
            ];
        })->values();

        $totalIn  = (float) $events->where('direction', 'in')->sum('amount');
        $totalOut = (float) $events->where('direction', 'out')->sum('amount');

        return [
            'from'            => $from->toDateString(),
            'to'              => $to->toDateString(),
            'opening_balance' => $opening,
            'events'          => $events,
            'by_day'          => $byDay,
            'by_week'         => $byWeek,
            'totals'          => [
                'in'         => $totalIn,
                'out'        => $totalOut,
                'net'        => round($totalIn - $totalOut, 2),
                'lowest'     => $lowest,
                'lowest_day' => $lowestDay,
            ],
        ];
    }
}
