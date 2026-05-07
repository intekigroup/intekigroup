<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Department;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\PayrollRun;
use App\Models\Staff;
use App\Models\StaffActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $totals = [
            'invoiced' => (float) Invoice::whereBetween('invoice_date', [$from, $to])->sum('grand_total'),
            'paid'     => (float) Invoice::whereBetween('invoice_date', [$from, $to])->sum('paid_total'),
            'expenses' => (float) Expense::whereBetween('expense_date', [$from, $to])->sum('amount'),
            'payroll'  => (float) PayrollRun::whereBetween('period_month', [$from, $to])->sum('net_total'),
        ];
        $totals['gross_profit'] = $totals['invoiced'] - $totals['expenses'] - $totals['payroll'];

        return view('reports.index', [
            'from'   => $from,
            'to'     => $to,
            'totals' => $totals,
        ]);
    }

    public function sales(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $brandRevenue = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select('brand_id',
                DB::raw('SUM(grand_total) as invoiced'),
                DB::raw('SUM(paid_total) as paid'),
                DB::raw('SUM(balance) as outstanding'),
                DB::raw('COUNT(*) as invoice_count'))
            ->groupBy('brand_id')
            ->get()
            ->keyBy('brand_id');

        $brands = Brand::orderBy('sort_order')->get();

        $monthly = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select(
                $this->monthSelect('invoice_date', 'month'),
                DB::raw('SUM(grand_total) as invoiced'),
                DB::raw('SUM(paid_total) as paid'),
            )
            ->groupBy('month')->orderBy('month')
            ->get();

        $topClients = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select('client_id',
                DB::raw('SUM(grand_total) as revenue'),
                DB::raw('COUNT(*) as invoice_count'))
            ->groupBy('client_id')
            ->orderByDesc('revenue')
            ->limit(10)
            ->with('client:id,name')
            ->get();

        $totals = [
            'invoiced'    => (float) $brandRevenue->sum('invoiced'),
            'paid'        => (float) $brandRevenue->sum('paid'),
            'outstanding' => (float) $brandRevenue->sum('outstanding'),
        ];
        $maxMonth = max(1.0, (float) $monthly->max('invoiced'));

        return view('reports.sales', compact('from', 'to', 'brands', 'brandRevenue', 'monthly', 'topClients', 'totals', 'maxMonth'));
    }

    public function arAging(): View
    {
        $today = Carbon::today();

        $buckets = [
            'current'    => ['min' => null,  'max' => 0,    'label' => 'Not yet due'],
            'd_1_30'     => ['min' => 1,     'max' => 30,   'label' => '1–30 days'],
            'd_31_60'    => ['min' => 31,    'max' => 60,   'label' => '31–60 days'],
            'd_61_90'    => ['min' => 61,    'max' => 90,   'label' => '61–90 days'],
            'd_90plus'   => ['min' => 91,    'max' => null, 'label' => '90+ days'],
        ];

        $invoices = Invoice::query()
            ->where('balance', '>', 0)
            ->whereNotIn('status', ['cancelled','refunded','written_off'])
            ->with(['brand:id,name,color', 'client:id,name'])
            ->get(['id','number','brand_id','client_id','due_date','grand_total','balance','status']);

        $rows = [];
        $bucketTotals = array_fill_keys(array_keys($buckets), 0.0);
        foreach ($invoices as $inv) {
            $due = $inv->due_date instanceof Carbon ? $inv->due_date : Carbon::parse($inv->due_date);
            $daysOverdue = $due->lessThanOrEqualTo($today) ? $due->diffInDays($today) : 0;

            $bucketKey = 'current';
            foreach ($buckets as $key => $b) {
                if ($key === 'current') continue;
                if ($b['min'] !== null && $daysOverdue >= $b['min'] && ($b['max'] === null || $daysOverdue <= $b['max'])) {
                    $bucketKey = $key;
                    break;
                }
            }

            $rows[] = [
                'invoice'      => $inv,
                'days_overdue' => $daysOverdue,
                'bucket'       => $bucketKey,
            ];
            $bucketTotals[$bucketKey] += (float) $inv->balance;
        }

        usort($rows, fn ($a, $b) => $b['days_overdue'] <=> $a['days_overdue']);

        return view('reports.ar', [
            'rows'         => $rows,
            'buckets'      => $buckets,
            'bucketTotals' => $bucketTotals,
            'totalAR'      => array_sum($bucketTotals),
        ]);
    }

    public function expenses(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $byBrand = Expense::query()
            ->whereBetween('expense_date', [$from, $to])
            ->select('brand_id', DB::raw('SUM(amount) as total'), DB::raw('SUM(paid_amount) as paid'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('brand_id')
            ->with('brand:id,name,color')
            ->get();

        $byCategoryGroup = Expense::query()
            ->whereBetween('expenses.expense_date', [$from, $to])
            ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->select(
                DB::raw("COALESCE(expense_categories.`group`, 'uncategorised') as cat_group"),
                DB::raw('SUM(expenses.amount) as total'),
            )
            ->groupBy('cat_group')
            ->orderByDesc('total')
            ->get();

        $byStatus = Expense::query()
            ->whereBetween('expense_date', [$from, $to])
            ->select('status', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')->get();

        $total = (float) $byBrand->sum('total');
        $maxBrand = max(1.0, (float) $byBrand->max('total'));
        $maxGroup = max(1.0, (float) $byCategoryGroup->max('total'));

        return view('reports.expenses', compact('from', 'to', 'byBrand', 'byCategoryGroup', 'byStatus', 'total', 'maxBrand', 'maxGroup'));
    }

    public function payroll(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $byMonth = PayrollRun::query()
            ->whereBetween('period_month', [$from, $to])
            ->select(
                $this->monthSelect('period_month', 'month'),
                DB::raw('SUM(gross_total) as gross'),
                DB::raw('SUM(deduction_total) as deductions'),
                DB::raw('SUM(net_total) as net'),
            )
            ->groupBy('month')->orderBy('month')->get();

        $byBrand = PayrollRun::query()
            ->whereBetween('period_month', [$from, $to])
            ->select('brand_id', DB::raw('SUM(net_total) as total'))
            ->groupBy('brand_id')
            ->with('brand:id,name,color')
            ->get();

        $totals = [
            'runs'       => PayrollRun::whereBetween('period_month', [$from, $to])->count(),
            'gross'      => (float) $byMonth->sum('gross'),
            'deductions' => (float) $byMonth->sum('deductions'),
            'net'        => (float) $byMonth->sum('net'),
            'staff'      => Staff::where('status', 'active')->count(),
        ];

        $maxMonth = max(1.0, (float) $byMonth->max('net'));

        return view('reports.payroll', compact('from', 'to', 'byMonth', 'byBrand', 'totals', 'maxMonth'));
    }

    public function activities(Request $request): View
    {
        [$from, $to] = $this->dateRange($request);

        $byStaff = StaffActivity::query()
            ->whereBetween('activity_date', [$from, $to])
            ->select('staff_id',
                DB::raw('SUM(hours_logged) as hours'),
                DB::raw('COUNT(*) as entries'),
                DB::raw('AVG(performance_rating) as avg_rating'))
            ->whereNotNull('staff_id')
            ->groupBy('staff_id')
            ->orderByDesc('hours')
            ->limit(20)
            ->with('staff:id,full_name,position')
            ->get();

        $byType = StaffActivity::query()
            ->whereBetween('activity_date', [$from, $to])
            ->select('activity_type', DB::raw('SUM(hours_logged) as hours'), DB::raw('COUNT(*) as entries'))
            ->groupBy('activity_type')
            ->orderByDesc('hours')
            ->get();

        $totals = [
            'entries'   => StaffActivity::whereBetween('activity_date', [$from, $to])->count(),
            'hours'     => (float) StaffActivity::whereBetween('activity_date', [$from, $to])->sum('hours_logged'),
            'support'   => StaffActivity::whereBetween('activity_date', [$from, $to])->where('support_needed', true)->count(),
            'submitted' => StaffActivity::whereBetween('activity_date', [$from, $to])->whereIn('status', ['submitted','reviewed','approved'])->count(),
        ];

        $maxHours = max(1.0, (float) $byStaff->max('hours'));
        $maxTypeHours = max(1.0, (float) $byType->max('hours'));

        return view('reports.activities', compact('from', 'to', 'byStaff', 'byType', 'totals', 'maxHours', 'maxTypeHours'));
    }

    public function cashflow(Request $request, \App\Services\CashflowForecastService $svc): View
    {
        $from    = Carbon::parse($request->query('from') ?: Carbon::today()->toDateString());
        $to      = Carbon::parse($request->query('to')   ?: Carbon::today()->addDays(89)->toDateString());
        $brandId = $request->query('brand_id');
        $opening = (float) $request->query('opening', 0);

        $forecast = $svc->build($from, $to, $brandId ? (int) $brandId : null, $opening);

        return view('reports.cashflow', [
            'forecast' => $forecast,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'brand_id' => $brandId, 'opening' => $opening],
        ]);
    }

    public function cashflowExport(Request $request, \App\Services\CashflowForecastService $svc): StreamedResponse
    {
        $from    = Carbon::parse($request->query('from') ?: Carbon::today()->toDateString());
        $to      = Carbon::parse($request->query('to')   ?: Carbon::today()->addDays(89)->toDateString());
        $brandId = $request->query('brand_id');
        $opening = (float) $request->query('opening', 0);

        $forecast = $svc->build($from, $to, $brandId ? (int) $brandId : null, $opening);

        return response()->streamDownload(function () use ($forecast) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date','Direction','Kind','Label','Brand','Amount','Meta']);
            foreach ($forecast['events'] as $e) {
                fputcsv($out, [$e['date'], $e['direction'], $e['kind'], $e['label'], $e['brand'] ?? '', $e['amount'], $e['meta'] ?? '']);
            }
            fputcsv($out, []);
            fputcsv($out, ['Day','In','Out','Net','Running balance']);
            foreach ($forecast['by_day'] as $d) {
                fputcsv($out, [$d['date'], $d['in'], $d['out'], $d['net'], $d['running']]);
            }
        }, 'cashflow-' . $forecast['from'] . '-to-' . $forecast['to'] . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function pnl(Request $request, \App\Services\PnLService $svc): View
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $data = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return view('reports.pnl', [
            'from' => $from, 'to' => $to,
            'data' => $data,
            'brands' => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'=> compact('brandId'),
            'activeBrand' => $brandId ? Brand::find((int) $brandId) : null,
        ]);
    }

    public function pnlExport(Request $request, \App\Services\PnLService $svc): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $data = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            $headers = array_merge(['Line'], $data['month_labels'], ['Total']);
            fputcsv($out, $headers);
            foreach ($data['rows'] as $r) {
                $row = [$r['label']];
                foreach ($data['months'] as $ym) $row[] = number_format((float) ($r['by_month'][$ym] ?? 0), 2, '.', '');
                $row[] = number_format((float) $r['total'], 2, '.', '');
                fputcsv($out, $row);
            }
            $netRow = ['Net profit'];
            foreach ($data['months'] as $ym) $netRow[] = number_format((float) ($data['net_by_month'][$ym] ?? 0), 2, '.', '');
            $netRow[] = number_format((float) $data['net_total'], 2, '.', '');
            fputcsv($out, $netRow);
        }, 'pnl-' . $from . '-to-' . $to . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function productivity(Request $request, \App\Services\ProductivityReportService $svc): View
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $r = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return view('reports.productivity', [
            'from'   => $from, 'to' => $to,
            'rows'   => $r['rows'],
            'totals' => $r['totals'],
            'brands' => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'=> compact('brandId'),
        ]);
    }

    public function productivityExport(Request $request, \App\Services\ProductivityReportService $svc): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $r = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Staff','Position','Department','Hours','Entries','Avg rating','Tasks done','Comms sent','Payments received','Amount received','Score']);
            foreach ($r['rows'] as $row) {
                fputcsv($out, [
                    $row['staff']->full_name, $row['staff']->position, $row['staff']->department?->name,
                    $row['hours'], $row['entries'], $row['avg_rating'],
                    $row['tasks_done'], $row['comms_sent'],
                    $row['pay_count'], $row['pay_amount'],
                    $row['score'],
                ]);
            }
        }, 'productivity-' . $from . '-to-' . $to . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function dailyActivities(Request $request): View
    {
        $date         = $request->query('date') ?: Carbon::today()->toDateString();
        $brandId      = $request->query('brand_id');
        $departmentId = $request->query('department_id');
        $staffId      = $request->query('staff_id');

        $base = StaffActivity::query()
            ->whereDate('activity_date', $date)
            ->when($brandId,      fn ($q, $b) => $q->where('brand_id', $b))
            ->when($departmentId, fn ($q, $d) => $q->whereHas('staff', fn ($s) => $s->where('department_id', $d)))
            ->when($staffId,      fn ($q, $s) => $q->where('staff_id', $s));

        $activities = (clone $base)
            ->with(['staff:id,full_name,position,department_id', 'brand:id,name,color', 'reviewedBy:id,name'])
            ->orderBy('staff_id')
            ->orderBy('start_time')
            ->get();

        $byStaff = $activities->groupBy('staff_id')->map(function ($items) {
            $first = $items->first();
            return [
                'staff_id'    => $first->staff_id,
                'staff_name'  => $first->staff?->full_name ?? '—',
                'position'    => $first->staff?->position ?? '',
                'entries'     => $items->count(),
                'hours'       => (float) $items->sum('hours_logged'),
                'support'     => (int)   $items->where('support_needed', true)->count(),
                'submitted'   => (int)   $items->whereIn('status', ['submitted','reviewed','approved'])->count(),
                'approved'    => (int)   $items->where('status', 'approved')->count(),
                'types'       => $items->groupBy('activity_type')->map->count()->toArray(),
                'rows'        => $items,
            ];
        })->values();

        $totals = [
            'entries'   => $activities->count(),
            'hours'     => (float) $activities->sum('hours_logged'),
            'support'   => $activities->where('support_needed', true)->count(),
            'submitted' => $activities->whereIn('status', ['submitted','reviewed','approved'])->count(),
            'staff'     => $byStaff->count(),
        ];

        $byType = $activities->groupBy('activity_type')->map(fn ($g) => [
            'count' => $g->count(),
            'hours' => (float) $g->sum('hours_logged'),
        ])->sortByDesc('hours');

        return view('reports.activities-daily', [
            'date'         => $date,
            'byStaff'      => $byStaff,
            'byType'       => $byType,
            'totals'       => $totals,
            'brands'       => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'departments'  => Department::where('is_active', true)->orderBy('name')->get(['id','name']),
            'staffOptions' => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'filters'      => compact('brandId','departmentId','staffId'),
        ]);
    }

    public function dailyActivitiesExport(Request $request): StreamedResponse
    {
        $date         = $request->query('date') ?: Carbon::today()->toDateString();
        $brandId      = $request->query('brand_id');
        $departmentId = $request->query('department_id');
        $staffId      = $request->query('staff_id');

        $rows = StaffActivity::query()
            ->whereDate('activity_date', $date)
            ->when($brandId,      fn ($q, $b) => $q->where('brand_id', $b))
            ->when($departmentId, fn ($q, $d) => $q->whereHas('staff', fn ($s) => $s->where('department_id', $d)))
            ->when($staffId,      fn ($q, $s) => $q->where('staff_id', $s))
            ->with(['staff:id,full_name,position', 'brand:id,name'])
            ->orderBy('staff_id')->orderBy('start_time')
            ->get();

        $filename = 'activities-' . $date . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date','Staff','Position','Brand','Type','Location','Start','End','Hours','Status','Summary','Output','Challenges','Next action','Support?']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->activity_date?->toDateString(),
                    $r->staff?->full_name,
                    $r->staff?->position,
                    $r->brand?->name,
                    $r->activity_type,
                    $r->work_location,
                    $r->start_time,
                    $r->end_time,
                    $r->hours_logged,
                    $r->status,
                    $r->summary,
                    $r->output,
                    $r->challenges,
                    $r->next_action,
                    $r->support_needed ? 'yes' : 'no',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function salesExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);

        $brandRevenue = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select('brand_id',
                DB::raw('SUM(grand_total) as invoiced'),
                DB::raw('SUM(paid_total) as paid'),
                DB::raw('SUM(balance) as outstanding'),
                DB::raw('COUNT(*) as invoice_count'))
            ->groupBy('brand_id')
            ->with('brand:id,name')
            ->get();

        $monthly = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select(
                $this->monthSelect('invoice_date', 'month'),
                DB::raw('SUM(grand_total) as invoiced'),
                DB::raw('SUM(paid_total) as paid'),
            )
            ->groupBy('month')->orderBy('month')
            ->get();

        $topClients = Invoice::query()
            ->whereBetween('invoice_date', [$from, $to])
            ->select('client_id',
                DB::raw('SUM(grand_total) as revenue'),
                DB::raw('COUNT(*) as invoice_count'))
            ->groupBy('client_id')
            ->orderByDesc('revenue')
            ->limit(50)
            ->with('client:id,name')
            ->get();

        return response()->streamDownload(function () use ($brandRevenue, $monthly, $topClients) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Sales by brand']);
            fputcsv($out, ['Brand', 'Invoices', 'Invoiced', 'Paid', 'Outstanding']);
            foreach ($brandRevenue as $r) {
                fputcsv($out, [$r->brand?->name ?? '—', (int) $r->invoice_count, (float) $r->invoiced, (float) $r->paid, (float) $r->outstanding]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Sales by month']);
            fputcsv($out, ['Month', 'Invoiced', 'Paid']);
            foreach ($monthly as $r) {
                fputcsv($out, [$r->month, (float) $r->invoiced, (float) $r->paid]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Top clients']);
            fputcsv($out, ['Client', 'Invoices', 'Revenue']);
            foreach ($topClients as $r) {
                fputcsv($out, [$r->client?->name ?? '—', (int) $r->invoice_count, (float) $r->revenue]);
            }
            fclose($out);
        }, "sales-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    public function arAgingExport(): StreamedResponse
    {
        $today = Carbon::today();

        $invoices = Invoice::query()
            ->where('balance', '>', 0)
            ->whereNotIn('status', ['cancelled','refunded','written_off'])
            ->with(['brand:id,name', 'client:id,name'])
            ->get(['id','number','brand_id','client_id','invoice_date','due_date','grand_total','paid_total','balance','status']);

        return response()->streamDownload(function () use ($invoices, $today) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice','Brand','Client','Issued','Due','Days overdue','Total','Paid','Balance','Status']);
            foreach ($invoices as $inv) {
                $due  = $inv->due_date instanceof Carbon ? $inv->due_date : Carbon::parse($inv->due_date);
                $days = $due->lessThanOrEqualTo($today) ? $due->diffInDays($today) : 0;
                fputcsv($out, [
                    $inv->number,
                    $inv->brand?->name ?? '—',
                    $inv->client?->name ?? '—',
                    $inv->invoice_date instanceof Carbon ? $inv->invoice_date->toDateString() : (string) $inv->invoice_date,
                    $due->toDateString(),
                    $days,
                    (float) $inv->grand_total,
                    (float) $inv->paid_total,
                    (float) $inv->balance,
                    $inv->status,
                ]);
            }
            fclose($out);
        }, 'ar-aging-' . $today->toDateString() . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function expensesExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);

        $rows = Expense::query()
            ->whereBetween('expenses.expense_date', [$from, $to])
            ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
            ->leftJoin('brands',             'expenses.brand_id',    '=', 'brands.id')
            ->leftJoin('suppliers',          'expenses.supplier_id', '=', 'suppliers.id')
            ->orderBy('expenses.expense_date', 'desc')
            ->get([
                'expenses.id', 'expenses.expense_date', 'expenses.number', 'expenses.description',
                'expenses.amount', 'expenses.paid_amount', 'expenses.status',
                'brands.name as brand_name',
                'suppliers.name as supplier_name',
                'expense_categories.name as category_name',
                DB::raw("expense_categories.`group` as category_group"),
            ]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date','Number','Description','Brand','Supplier','Category','Group','Amount','Paid','Balance','Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->expense_date instanceof Carbon ? $r->expense_date->toDateString() : (string) $r->expense_date,
                    $r->number,
                    $r->description,
                    $r->brand_name ?? '—',
                    $r->supplier_name ?? '—',
                    $r->category_name ?? 'uncategorised',
                    $r->category_group ?? 'uncategorised',
                    (float) $r->amount,
                    (float) $r->paid_amount,
                    (float) ($r->amount - $r->paid_amount),
                    $r->status,
                ]);
            }
            fclose($out);
        }, "expenses-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    public function payrollExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);

        $runs = PayrollRun::query()
            ->whereBetween('period_month', [$from, $to])
            ->with(['brand:id,name', 'lines.staff:id,full_name,position'])
            ->orderBy('period_month')
            ->get();

        return response()->streamDownload(function () use ($runs) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Payroll runs']);
            fputcsv($out, ['Period','Brand','Status','Staff count','Gross','Deductions','Net']);
            foreach ($runs as $run) {
                fputcsv($out, [
                    $run->period_month instanceof Carbon ? $run->period_month->format('Y-m') : (string) $run->period_month,
                    $run->brand?->name ?? '—',
                    $run->status,
                    $run->lines->count(),
                    (float) $run->gross_total,
                    (float) $run->deduction_total,
                    (float) $run->net_total,
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Payroll lines']);
            fputcsv($out, ['Period','Brand','Staff','Position','Gross','Deductions','Net']);
            foreach ($runs as $run) {
                $period = $run->period_month instanceof Carbon ? $run->period_month->format('Y-m') : (string) $run->period_month;
                foreach ($run->lines as $line) {
                    $deductions = (float) $line->gross_pay - (float) $line->net_pay;
                    fputcsv($out, [
                        $period,
                        $run->brand?->name ?? '—',
                        $line->staff?->full_name ?? '—',
                        $line->staff?->position ?? '',
                        (float) $line->gross_pay,
                        $deductions,
                        (float) $line->net_pay,
                    ]);
                }
            }
            fclose($out);
        }, "payroll-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    public function vat(Request $request, \App\Services\VatReportService $svc): View
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $data = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return view('reports.vat', [
            'from' => $from, 'to' => $to,
            'data' => $data,
            'brands' => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color','vrn']),
            'filters' => compact('brandId'),
        ]);
    }

    public function vatExport(Request $request, \App\Services\VatReportService $svc): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);
        $brandId = $request->query('brand_id');
        $data = $svc->build(Carbon::parse($from), Carbon::parse($to), $brandId ? (int) $brandId : null);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['VAT report', $data['from'] . ' to ' . $data['to']]);
            fputcsv($out, []);
            fputcsv($out, ['Brand','VRN','Invoices','Net sales','Output VAT','Expenses','Gross purchases','Input VAT','Net VAT payable']);

            foreach ($data['rows'] as $r) {
                fputcsv($out, [
                    $r['brand']->name,
                    $r['brand']->vrn ?: '',
                    $r['invoice_count'],
                    number_format($r['net_sales'], 2, '.', ''),
                    number_format($r['output_vat'], 2, '.', ''),
                    $r['expense_count'],
                    number_format($r['gross_purchases'], 2, '.', ''),
                    number_format($r['input_vat'], 2, '.', ''),
                    number_format($r['net_payable'], 2, '.', ''),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['TOTALS', '', $data['totals']['invoice_count'], '',
                number_format($data['totals']['output_vat'], 2, '.', ''),
                $data['totals']['expense_count'], '',
                number_format($data['totals']['input_vat'], 2, '.', ''),
                number_format($data['totals']['net'], 2, '.', '')]);

            fclose($out);
        }, "vat-{$data['from']}-to-{$data['to']}.csv", ['Content-Type' => 'text/csv']);
    }

    /** @return array{0:string,1:string} */
    private function dateRange(Request $request): array
    {
        $from = $request->query('from') ?: Carbon::today()->startOfMonth()->subMonths(2)->toDateString();
        $to   = $request->query('to')   ?: Carbon::today()->toDateString();
        return [$from, $to];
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
