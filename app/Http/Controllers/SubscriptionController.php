<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscriptionRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Service;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    private const STATUSES = [
        'draft'     => 'Draft',
        'trial'     => 'Trial',
        'active'    => 'Active',
        'due_soon'  => 'Due soon',
        'overdue'   => 'Overdue',
        'suspended' => 'Suspended',
        'cancelled' => 'Cancelled',
        'expired'   => 'Expired',
    ];

    private const PRODUCTS = [
        'softshop' => 'SoftShop',
        'microfin' => 'MicroFin',
    ];

    private const CYCLES = [
        'monthly'   => 'Monthly',
        'quarterly' => 'Quarterly',
        'annual'    => 'Annual',
    ];

    private const SUPPORT_LEVELS = [
        'basic'    => 'Basic',
        'standard' => 'Standard',
        'premium'  => 'Premium',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $product = $request->query('product');
        $status  = $request->query('status');

        $subs = Subscription::query()
            ->with(['brand:id,name,color', 'client:id,name', 'service:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('package', 'like', "%{$q}%")
                  ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($product, fn ($qb, $p) => $qb->where('product', $p))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->orderBy('expiry_date')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'    => Subscription::count(),
            'active'   => Subscription::whereIn('status', ['active','trial','due_soon'])->count(),
            'overdue'  => Subscription::where('status', 'overdue')->count(),
            'mrr'      => $this->monthlyRecurringRevenue(),
        ];

        return view('subscriptions.index', [
            'subs'      => $subs,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'   => compact('q', 'brandId', 'product', 'status'),
            'statuses'  => self::STATUSES,
            'products'  => self::PRODUCTS,
            'totals'    => $totals,
        ]);
    }

    public function create(): View
    {
        $sub = new Subscription([
            'product'          => 'softshop',
            'billing_cycle'    => 'monthly',
            'start_date'       => Carbon::today()->toDateString(),
            'expiry_date'      => Carbon::today()->addMonth()->toDateString(),
            'users_allowed'    => 1,
            'branches_allowed' => 1,
            'support_level'    => 'basic',
            'status'           => 'draft',
            'setup_fee'        => 0,
            'subscription_fee' => 0,
        ]);

        return view('subscriptions.form', $this->formData($sub));
    }

    public function store(SubscriptionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['number'] = $this->nextNumber($data['brand_id']);

        $sub = Subscription::create($data);

        return redirect()
            ->route('subscriptions.show', $sub)
            ->with('success', "Subscription {$sub->number} created.");
    }

    public function show(Subscription $subscription): View
    {
        $subscription->load(['brand', 'client', 'service:id,name']);
        return view('subscriptions.show', [
            'sub'             => $subscription,
            'statuses'        => self::STATUSES,
            'products'        => self::PRODUCTS,
            'cycles'          => self::CYCLES,
            'supportLevels'   => self::SUPPORT_LEVELS,
        ]);
    }

    public function edit(Subscription $subscription): View
    {
        return view('subscriptions.form', $this->formData($subscription));
    }

    public function update(SubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $subscription->update($request->validated());

        return redirect()
            ->route('subscriptions.show', $subscription)
            ->with('success', "Subscription {$subscription->number} updated.");
    }

    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        $start = Carbon::parse($subscription->expiry_date)->isPast()
            ? Carbon::today()
            : Carbon::parse($subscription->expiry_date);

        $expiry = match ($subscription->billing_cycle) {
            'quarterly' => $start->copy()->addMonths(3),
            'annual'    => $start->copy()->addYear(),
            default     => $start->copy()->addMonth(),
        };

        $subscription->update([
            'start_date'  => $start->toDateString(),
            'expiry_date' => $expiry->toDateString(),
            'status'      => 'active',
        ]);

        return back()->with('success', "Subscription renewed to {$expiry->format('M j, Y')}.");
    }

    public function destroy(Subscription $subscription): RedirectResponse
    {
        $number = $subscription->number;
        $subscription->delete();

        return redirect()
            ->route('subscriptions.index')
            ->with('success', "Subscription {$number} archived.");
    }

    private function formData(Subscription $sub): array
    {
        return [
            'sub'           => $sub,
            'brands'        => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'       => Client::orderBy('name')->get(['id','name','phone']),
            'services'      => Service::where('is_active', true)
                ->where('service_type', 'subscription')
                ->orderBy('name')->get(['id','name','brand_id','default_price','unit']),
            'statuses'      => self::STATUSES,
            'products'      => self::PRODUCTS,
            'cycles'        => self::CYCLES,
            'supportLevels' => self::SUPPORT_LEVELS,
        ];
    }

    private function monthlyRecurringRevenue(): float
    {
        $rows = Subscription::query()
            ->whereIn('status', ['active','trial','due_soon'])
            ->get(['billing_cycle','subscription_fee']);

        return (float) $rows->sum(fn ($s) => match ($s->billing_cycle) {
            'quarterly' => (float) $s->subscription_fee / 3,
            'annual'    => (float) $s->subscription_fee / 12,
            default     => (float) $s->subscription_fee,
        });
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'SUB') . '-SUB';
        $year   = date('Y');
        $count  = Subscription::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
