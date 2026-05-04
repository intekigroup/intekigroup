<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteProEventRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InviteProEvent;
use App\Models\InviteProPackage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InviteProController extends Controller
{
    private const STATUSES = [
        'draft'             => 'Draft',
        'package_selected'  => 'Package selected',
        'awaiting_payment'  => 'Awaiting payment',
        'ready'             => 'Ready',
        'sending'           => 'Sending',
        'in_progress'       => 'In progress',
        'completed'         => 'Completed',
        'cancelled'         => 'Cancelled',
    ];

    private const TYPES = [
        'wedding'      => 'Wedding',
        'sendoff'      => 'Sendoff',
        'kitchen_party'=> 'Kitchen party',
        'birthday'     => 'Birthday',
        'corporate'    => 'Corporate',
        'contribution' => 'Contribution',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');
        $type    = $request->query('type');

        $events = InviteProEvent::query()
            ->with(['brand:id,name,color', 'client:id,name', 'package:id,name', 'operator:id,name'])
            ->withCount('guests')
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('name', 'like', "%{$q}%")
                  ->orWhere('venue_name', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($type, fn ($qb, $t) => $qb->where('event_type', $t))
            ->orderBy('event_date')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'events'   => InviteProEvent::count(),
            'upcoming' => InviteProEvent::where('event_date', '>=', now())->count(),
            'guests'   => InviteProEvent::sum('estimated_guests'),
            'packages' => InviteProPackage::where('is_active', true)->count(),
        ];

        return view('invitepro.index', [
            'events'   => $events,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('q', 'brandId', 'status', 'type'),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        $event = new InviteProEvent([
            'event_date'       => now()->addMonth()->toDateTimeString(),
            'estimated_guests' => 0,
            'status'           => 'draft',
            'event_type'       => 'wedding',
            'channels'         => ['whatsapp'],
        ]);

        return view('invitepro.form', $this->formData($event));
    }

    public function store(InviteProEventRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['number']   = $this->nextNumber($data['brand_id']);
        $data['channels'] = $data['channels'] ?? [];

        $event = InviteProEvent::create($data);

        return redirect()
            ->route('invitepro.events.show', $event)
            ->with('success', "Event {$event->number} created.");
    }

    public function show(InviteProEvent $event): View
    {
        $event->load(['brand', 'client', 'package', 'operator:id,name']);

        $guests = $event->guests()
            ->orderBy('name')
            ->paginate(50, ['*'], 'guests');

        $stats = [
            'total'      => $event->guests()->count(),
            'sent'       => $event->guests()->whereIn('status', ['sent','delivered','confirmed','scanned','duplicate_scan'])->count(),
            'confirmed'  => $event->guests()->where('status', 'confirmed')->count(),
            'declined'   => $event->guests()->where('status', 'declined')->count(),
            'scanned'    => $event->guests()->whereIn('status', ['scanned','duplicate_scan'])->count(),
            'vip'        => $event->guests()->where('is_vip', true)->count(),
        ];

        // Finance roll-up: invoices + expenses hard-linked to this event via allocatable morph.
        $invoices = Invoice::query()
            ->where('allocatable_type', InviteProEvent::class)
            ->where('allocatable_id', $event->id)
            ->orderByDesc('invoice_date')
            ->get(['id','number','invoice_date','grand_total','paid_total','balance','status']);

        $expenses = Expense::query()
            ->where('allocatable_type', InviteProEvent::class)
            ->where('allocatable_id', $event->id)
            ->orderByDesc('expense_date')
            ->get(['id','number','expense_date','amount','paid_amount','balance','status','description']);

        $finance = [
            'revenue_total' => (float) $invoices->sum('grand_total'),
            'revenue_paid'  => (float) $invoices->sum('paid_total'),
            'revenue_due'   => (float) $invoices->sum('balance'),
            'cost_total'    => (float) $expenses->sum('amount'),
            'cost_paid'     => (float) $expenses->sum('paid_amount'),
            'package_price' => (float) ($event->package?->price ?? 0),
        ];
        $finance['margin'] = $finance['revenue_total'] - $finance['cost_total'];

        return view('invitepro.show', [
            'event'    => $event,
            'guests'   => $guests,
            'stats'    => $stats,
            'invoices' => $invoices,
            'expenses' => $expenses,
            'finance'  => $finance,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function edit(InviteProEvent $event): View
    {
        return view('invitepro.form', $this->formData($event));
    }

    public function update(InviteProEventRequest $request, InviteProEvent $event): RedirectResponse
    {
        $data = $request->validated();
        $data['channels'] = $data['channels'] ?? [];
        $event->update($data);

        return redirect()
            ->route('invitepro.events.show', $event)
            ->with('success', "Event {$event->number} updated.");
    }

    public function destroy(InviteProEvent $event): RedirectResponse
    {
        $number = $event->number;
        $event->delete();

        return redirect()
            ->route('invitepro.index')
            ->with('success', "Event {$number} archived.");
    }

    private function formData(InviteProEvent $event): array
    {
        return [
            'event'      => $event,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'    => Client::orderBy('name')->get(['id','name','phone']),
            'packages'   => InviteProPackage::where('is_active', true)->orderBy('price')->get(['id','name','price','guest_limit']),
            'operators'  => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses'   => self::STATUSES,
            'types'      => self::TYPES,
        ];
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'INV') . '-EVT';
        $year   = date('Y');
        $count  = InviteProEvent::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
