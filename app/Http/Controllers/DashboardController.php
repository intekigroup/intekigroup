<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Invoice;
use App\Scopes\BrandScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Scope context: who is the user, which brands can they see, and is one pinned?
        $user        = Auth::user();
        $allowedIds  = BrandScope::userAllowedBrandIds($user); // null = super (all)
        $pinnedId    = (int) (Session::get('active_brand_id') ?: 0) ?: null;

        $allBrands = Brand::where('is_active', true)->orderBy('sort_order')->get();
        $brands    = $allowedIds === null ? $allBrands : $allBrands->whereIn('id', $allowedIds)->values();

        $activeBrand = $pinnedId ? $brands->firstWhere('id', $pinnedId) : null;
        $scopeLabel  = $activeBrand
            ? $activeBrand->name
            : ($allowedIds === null ? 'All brands' : ('Your ' . $brands->count() . ' brand' . ($brands->count() === 1 ? '' : 's')));

        // Invoice model already has BrandScope global scope so these aggregates
        // reflect membership + pinned brand automatically.
        $totalInvoiced = (float) Invoice::sum('grand_total');
        $totalPaid     = (float) Invoice::sum('paid_total');
        $balance       = (float) Invoice::sum('balance');
        $overdue       = (float) Invoice::where('status', 'overdue')->sum('balance');
        $clientsCount  = Client::count();

        $kpis = [
            ['label' => 'Total invoiced', 'value' => $this->money($totalInvoiced), 'trend' =>  1, 'hint' => $scopeLabel],
            ['label' => 'Total paid',     'value' => $this->money($totalPaid),     'trend' =>  1, 'hint' => 'all-time · ' . $scopeLabel],
            ['label' => 'Outstanding',    'value' => $this->money($balance),       'trend' => -1, 'hint' => 'unpaid · ' . $scopeLabel],
            ['label' => 'Overdue',        'value' => $this->money($overdue),       'trend' => -1, 'hint' => 'past due · ' . $scopeLabel],
            ['label' => 'Clients',        'value' => (string) $clientsCount,        'trend' =>  1, 'hint' => $scopeLabel],
        ];

        $brandRevenue = Invoice::select('brand_id', DB::raw('SUM(grand_total) as revenue'))
            ->groupBy('brand_id')->pluck('revenue', 'brand_id');

        // If a single brand is pinned, only show that one row in the perf chart.
        $perfBrands = $activeBrand ? collect([$activeBrand]) : $brands;
        $maxRevenue = max(1.0, (float) $brandRevenue->max());
        $brandPerformance = $perfBrands->map(function (Brand $b) use ($brandRevenue, $maxRevenue) {
            $rev = (float) ($brandRevenue[$b->id] ?? 0);
            return [
                'name'     => $b->name,
                'color'    => 'bg-[' . $b->color . ']',
                'style'    => 'background-color:' . $b->color,
                'revenue'  => $rev,
                'percent'  => max(4, (int) round(($rev / $maxRevenue) * 100)),
            ];
        })->values()->all();

        $approvals = [
            ['title' => 'Welcome to Inteki Central OS',     'meta' => 'Sign in completed · system ready', 'icon' => 'spark'],
            ['title' => 'Configure brand bank details',     'meta' => 'Settings → Brands',               'icon' => 'cog'],
            ['title' => 'Create your first invoice',         'meta' => 'Invoices → New invoice',           'icon' => 'receipt'],
        ];

        $recentInvoices = Invoice::with(['brand:id,name,color', 'client:id,name'])
            ->latest('id')->limit(5)->get()
            ->map(fn (Invoice $i) => [
                'number'      => $i->number,
                'brand'       => $i->brand?->name ?? '—',
                'brand_color' => 'background-color:' . ($i->brand?->color ?? '#1a3fe6'),
                'client'      => $i->client?->name ?? '—',
                'total'       => (float) $i->grand_total,
                'balance'     => (float) $i->balance,
                'status_html' => $this->statusBadge($i->status),
            ])->all();

        $activity = AuditLog::with('user:id,name')
            ->latest('id')->limit(8)->get()
            ->map(fn (AuditLog $a) => [
                'dot'  => $this->actionDot($a->action),
                'text' => $this->describeAudit($a),
                'time' => $a->created_at?->diffForHumans() ?? '—',
            ])->all();

        if (empty($activity)) {
            $activity = [
                ['dot' => 'bg-slate-400', 'text' => 'No activity recorded yet — interact with a record to populate the feed.', 'time' => 'now'],
            ];
        }

        // Prior-month digest widget — only for users who can see reports.
        $digest = null;
        if ($user?->can('report.view')) {
            $digest = Cache::remember('dashboard.digest.last_month', 3600, function () {
                return app(\App\Services\MonthlyDigestService::class)->build();
            });
        }

        $hidden = $user ? \App\Support\DashboardLayout::hiddenFor($user->id) : [];

        return view('dashboard', [
            'kpis'             => $kpis,
            'brandPerformance' => $brandPerformance,
            'approvals'        => $approvals,
            'recentInvoices'   => $recentInvoices,
            'activity'         => $activity,
            'scopeLabel'       => $scopeLabel,
            'activeBrand'      => $activeBrand,
            'isSuper'          => $allowedIds === null,
            'digest'           => $digest,
            'hiddenWidgets'    => $hidden,
        ]);
    }

    public function customize(\Illuminate\Http\Request $request): \Illuminate\View\View
    {
        return view('dashboard.customize', [
            'widgets' => \App\Support\DashboardLayout::WIDGETS,
            'hidden'  => \App\Support\DashboardLayout::hiddenFor($request->user()->id),
        ]);
    }

    public function saveCustomize(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $hidden = (array) $request->input('hidden', []);
        \App\Support\DashboardLayout::setHidden($request->user()->id, $hidden);
        return redirect()->route('dashboard')->with('success', 'Dashboard layout saved.');
    }

    private function money(float $v): string
    {
        if ($v >= 1_000_000) return 'TZS ' . number_format($v / 1_000_000, 1) . 'M';
        if ($v >= 1_000)     return 'TZS ' . number_format($v / 1_000, 1) . 'K';
        return 'TZS ' . number_format($v);
    }

    private function actionDot(string $action): string
    {
        return match ($action) {
            'created'       => 'bg-emerald-500',
            'updated'       => 'bg-sky-500',
            'deleted'       => 'bg-amber-500',
            'force_deleted' => 'bg-red-500',
            'restored'      => 'bg-violet-500',
            default         => 'bg-slate-400',
        };
    }

    private function describeAudit(AuditLog $a): string
    {
        $who     = $a->user?->name ?? 'System';
        $what    = class_basename($a->subject_type ?? '');
        $id      = $a->subject_id ? '#' . $a->subject_id : '';
        $action  = match ($a->action) {
            'force_deleted' => 'permanently deleted',
            default         => $a->action,
        };
        return Str::limit("{$who} {$action} {$what} {$id}", 110);
    }

    private function statusBadge(string $status): string
    {
        $map = [
            'draft'    => ['class' => 'badge-draft',    'label' => 'Draft'],
            'sent'     => ['class' => 'badge-pending',  'label' => 'Sent'],
            'partial'  => ['class' => 'badge-partial',  'label' => 'Partial'],
            'paid'     => ['class' => 'badge-paid',     'label' => 'Paid'],
            'overdue'  => ['class' => 'badge-overdue',  'label' => 'Overdue'],
            'approved' => ['class' => 'badge-approved', 'label' => 'Approved'],
            'cancelled'=> ['class' => 'badge-rejected', 'label' => 'Cancelled'],
        ];
        $b = $map[$status] ?? ['class' => 'badge-draft', 'label' => ucfirst($status)];
        return '<span class="' . $b['class'] . '">' . $b['label'] . '</span>';
    }
}
