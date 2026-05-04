<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuotationRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuotationController extends Controller
{
    private const STATUSES = [
        'draft'             => 'Draft',
        'pending_approval'  => 'Pending approval',
        'approved'          => 'Approved',
        'sent'              => 'Sent',
        'viewed'            => 'Viewed',
        'accepted'          => 'Accepted',
        'rejected'          => 'Rejected',
        'expired'           => 'Expired',
        'converted'         => 'Converted',
        'cancelled'         => 'Cancelled',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');

        $quotations = Quotation::query()
            ->with(['brand:id,name,color', 'client:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('quotations.index', [
            'quotations' => $quotations,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'    => compact('q', 'brandId', 'status'),
            'statuses'   => self::STATUSES,
        ]);
    }

    public function create(Request $request): View
    {
        $quotation = new Quotation([
            'quotation_date' => Carbon::today()->toDateString(),
            'valid_until'    => Carbon::today()->addDays(14)->toDateString(),
            'currency'       => 'TZS',
            'status'         => 'draft',
        ]);

        $items = [['name' => '', 'unit' => 'pcs', 'quantity' => 1, 'unit_price' => 0, 'discount' => 0, 'tax_rate' => 0]];

        if ($leadId = $request->query('from_lead')) {
            $lead = Lead::find($leadId);
            if ($lead) {
                $quotation->brand_id  = $lead->brand_id;
                $quotation->client_id = $lead->client_id;
                $quotation->lead_id   = $lead->id;
                if ($lead->service) {
                    $items = [[
                        'service_id' => $lead->service_id,
                        'name'       => $lead->service->name,
                        'unit'       => $lead->service->unit ?? 'pcs',
                        'quantity'   => 1,
                        'unit_price' => $lead->estimated_budget ?: 0,
                        'discount'   => 0,
                        'tax_rate'   => 0,
                    ]];
                }
            }
        }

        return view('quotations.form', [
            'quotation' => $quotation,
            'items'     => $items,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'   => Client::orderBy('name')->get(['id','name','phone']),
            'services'  => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id','default_price','unit','tax_rate']),
            'statuses'  => self::STATUSES,
        ]);
    }

    public function store(QuotationRequest $request): RedirectResponse
    {
        $data  = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $totals = $this->calculateTotals($items);
        $data = array_merge($data, $totals);
        $data['number'] = $this->nextNumber($data['brand_id']);

        $quotation = DB::transaction(function () use ($data, $items) {
            $quotation = Quotation::create($data);
            foreach ($items as $i => $row) {
                $quotation->items()->create($this->prepareItem($row, $i));
            }
            // If this quotation came from a lead, advance the lead's status.
            if (! empty($quotation->lead_id)) {
                $lead = Lead::find($quotation->lead_id);
                if ($lead && in_array($lead->status, ['new','contacted','requirements','quotation_needed'], true)) {
                    $lead->forceFill(['status' => 'quotation_sent'])->save();
                }
            }
            return $quotation;
        });

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->number} created.");
    }

    public function convertToInvoice(Quotation $quotation): RedirectResponse
    {
        if (in_array($quotation->status, ['draft','pending_approval'], true)) {
            $quotation->forceFill([
                'status'      => 'approved',
                'approved_at' => now(),
                'approved_by_id' => request()->user()?->id,
            ])->save();
        }

        return redirect()
            ->route('invoices.create', ['from_quotation' => $quotation->id])
            ->with('success', "Quotation {$quotation->number} approved. Review the invoice and save.");
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load(['brand', 'client', 'items.service:id,name', 'preparedBy:id,name', 'approvedBy:id,name']);
        return view('quotations.show', [
            'quotation' => $quotation,
            'statuses'  => self::STATUSES,
        ]);
    }

    public function edit(Quotation $quotation): View
    {
        $quotation->load('items');
        return view('quotations.form', [
            'quotation' => $quotation,
            'items'     => $quotation->items->map(fn ($i) => $i->only(['id','service_id','name','description','unit','quantity','unit_price','discount','tax_rate']))->all(),
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'   => Client::orderBy('name')->get(['id','name','phone']),
            'services'  => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id','default_price','unit','tax_rate']),
            'statuses'  => self::STATUSES,
        ]);
    }

    public function update(QuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $data  = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $totals = $this->calculateTotals($items);
        $data = array_merge($data, $totals);

        DB::transaction(function () use ($quotation, $data, $items) {
            $quotation->update($data);
            $quotation->items()->delete();
            foreach ($items as $i => $row) {
                $quotation->items()->create($this->prepareItem($row, $i));
            }
        });

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->number} updated.");
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        $number = $quotation->number;
        $quotation->delete();

        return redirect()
            ->route('quotations.index')
            ->with('success', "Quotation {$number} archived.");
    }

    private function calculateTotals(array $items): array
    {
        $subtotal = 0.0;
        $discount = 0.0;
        $tax      = 0.0;

        foreach ($items as $row) {
            $qty   = (float) ($row['quantity']   ?? 0);
            $price = (float) ($row['unit_price'] ?? 0);
            $disc  = (float) ($row['discount']   ?? 0);
            $rate  = (float) ($row['tax_rate']   ?? 0);

            $line = max(0, ($qty * $price) - $disc);
            $taxAmt = round($line * $rate / 100, 2);

            $subtotal += $qty * $price;
            $discount += $disc;
            $tax      += $taxAmt;
        }

        $grand = round($subtotal - $discount + $tax, 2);

        return [
            'subtotal'       => round($subtotal, 2),
            'discount_total' => round($discount, 2),
            'tax_total'      => round($tax, 2),
            'grand_total'    => $grand,
        ];
    }

    private function prepareItem(array $row, int $index): array
    {
        $qty   = (float) ($row['quantity']   ?? 0);
        $price = (float) ($row['unit_price'] ?? 0);
        $disc  = (float) ($row['discount']   ?? 0);
        $rate  = (float) ($row['tax_rate']   ?? 0);
        $line  = max(0, ($qty * $price) - $disc);
        $line += round($line * $rate / 100, 2);

        return [
            'service_id'  => $row['service_id'] ?? null,
            'name'        => $row['name'],
            'description' => $row['description'] ?? null,
            'unit'        => $row['unit'] ?? 'pcs',
            'quantity'    => $qty,
            'unit_price'  => $price,
            'discount'    => $disc,
            'tax_rate'    => $rate,
            'line_total'  => round($line, 2),
            'sort_order'  => $index,
        ];
    }

    private function nextNumber(int $brandId): string
    {
        $brand = Brand::find($brandId);
        $prefix = $brand?->proforma_prefix ?: 'PI';
        $year = date('Y');
        $count = Quotation::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
