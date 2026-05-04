<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeadRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    private const STATUSES = [
        'new'              => 'New',
        'contacted'        => 'Contacted',
        'requirements'     => 'Gathering requirements',
        'quotation_needed' => 'Quotation needed',
        'quotation_sent'   => 'Quotation sent',
        'negotiation'      => 'Negotiation',
        'won'              => 'Won',
        'lost'             => 'Lost',
        'dormant'          => 'Dormant',
        'converted'        => 'Converted',
    ];

    public function index(Request $request): View
    {
        $q        = trim((string) $request->query('q', ''));
        $brandId  = $request->query('brand_id');
        $status   = $request->query('status');
        $priority = $request->query('priority');

        $leads = Lead::query()
            ->with(['brand:id,name,color', 'client:id,name', 'service:id,name', 'assignedUser:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('lead_code', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($priority, fn ($qb, $p) => $qb->where('priority', $p))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $statusCounts = Lead::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return view('leads.index', [
            'leads'        => $leads,
            'brands'       => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'      => compact('q', 'brandId', 'status', 'priority'),
            'statuses'     => self::STATUSES,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function create(): View
    {
        return view('leads.form', [
            'lead'     => new Lead(['priority' => 'normal', 'status' => 'new', 'estimated_budget' => 0]),
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone']),
            'services' => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id']),
            'users'    => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(LeadRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['lead_code'] = $this->nextLeadCode();

        $lead = Lead::create($data);

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', "Lead {$lead->lead_code} created.");
    }

    public function show(Lead $lead): View
    {
        $lead->load(['brand:id,name,color', 'client', 'service:id,name', 'assignedUser:id,name']);
        return view('leads.show', [
            'lead'     => $lead,
            'statuses' => self::STATUSES,
        ]);
    }

    public function edit(Lead $lead): View
    {
        return view('leads.form', [
            'lead'     => $lead,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone']),
            'services' => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id']),
            'users'    => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        $lead->update($request->validated());

        return redirect()
            ->route('leads.show', $lead)
            ->with('success', "Lead {$lead->lead_code} updated.");
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $code = $lead->lead_code;
        $lead->delete();

        return redirect()
            ->route('leads.index')
            ->with('success', "Lead {$code} archived.");
    }

    private function nextLeadCode(): string
    {
        $next = (int) (Lead::withTrashed()->max('id') ?? 0) + 1;
        return 'LD-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
