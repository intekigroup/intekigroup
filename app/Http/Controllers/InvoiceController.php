<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InviteProEvent;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    private const STATUSES = [
        'draft'             => 'Draft',
        'pending_approval'  => 'Pending approval',
        'approved'          => 'Approved',
        'sent'              => 'Sent',
        'viewed'            => 'Viewed',
        'partial'           => 'Partial',
        'paid'              => 'Paid',
        'overdue'           => 'Overdue',
        'cancelled'         => 'Cancelled',
        'refunded'          => 'Refunded',
        'written_off'       => 'Written off',
        'converted'         => 'Converted',
    ];

    private const TYPES = [
        'proforma'    => 'Proforma',
        'invoice'     => 'Invoice',
        'tax_invoice' => 'Tax invoice',
    ];

    private const ALLOCATIONS = [
        'general'         => 'General',
        'project'         => 'Project',
        'printing_job'    => 'Printing job',
        'invitepro_event' => 'InvitePro event',
        'subscription'    => 'Subscription',
        'video_project'   => 'Video project',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');
        $type    = $request->query('type');

        $invoices = Invoice::query()
            ->with(['brand:id,name,color', 'client:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($type, fn ($qb, $t) => $qb->where('invoice_type', $t))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'invoiced' => (float) Invoice::sum('grand_total'),
            'paid'     => (float) Invoice::sum('paid_total'),
            'balance'  => (float) Invoice::sum('balance'),
            'overdue'  => (float) Invoice::where('status', 'overdue')->sum('balance'),
        ];

        return view('invoices.index', [
            'invoices' => $invoices,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('q', 'brandId', 'status', 'type'),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'totals'   => $totals,
        ]);
    }

    public function create(Request $request): View
    {
        $invoice = new Invoice([
            'invoice_type'    => 'invoice',
            'invoice_date'    => Carbon::today()->toDateString(),
            'due_date'        => Carbon::today()->addDays(14)->toDateString(),
            'currency'        => 'TZS',
            'status'          => 'draft',
            'allocation_type' => 'general',
        ]);

        $items = [['name' => '', 'unit' => 'pcs', 'quantity' => 1, 'unit_price' => 0, 'discount' => 0, 'tax_rate' => 0]];

        if ($quotationId = $request->query('from_quotation')) {
            $quotation = Quotation::with('items')->find($quotationId);
            if ($quotation) {
                $invoice->brand_id     = $quotation->brand_id;
                $invoice->client_id    = $quotation->client_id;
                $invoice->quotation_id = $quotation->id;
                $invoice->terms        = $quotation->terms;
                $invoice->notes        = $quotation->notes;
                if ($quotation->items->count()) {
                    $items = $quotation->items->map(fn ($it) => [
                        'service_id'  => $it->service_id,
                        'name'        => $it->name,
                        'description' => $it->description,
                        'unit'        => $it->unit,
                        'quantity'    => (float) $it->quantity,
                        'unit_price'  => (float) $it->unit_price,
                        'discount'    => (float) $it->discount,
                        'tax_rate'    => (float) $it->tax_rate,
                    ])->all();
                }
            }
        }

        $brand = $invoice->brand_id ? Brand::find($invoice->brand_id) : null;
        if ($brand) {
            $invoice->payment_instructions = $brand->payment_instructions;
            $invoice->terms                = $invoice->terms ?: $brand->default_terms;
        }

        return view('invoices.form', [
            'invoice'     => $invoice,
            'items'       => $items,
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color','payment_instructions','default_terms']),
            'clients'     => Client::orderBy('name')->get(['id','name','phone']),
            'services'    => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id','default_price','unit','tax_rate']),
            'events'      => InviteProEvent::orderByDesc('event_date')->get(['id','number','name','brand_id','client_id']),
            'statuses'    => self::STATUSES,
            'types'       => self::TYPES,
            'allocations' => self::ALLOCATIONS,
        ]);
    }

    public function store(InvoiceRequest $request): RedirectResponse
    {
        $data  = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $this->resolveAllocatable($data);

        $totals = $this->calculateTotals($items);
        $data = array_merge($data, $totals);
        $data['paid_total'] = 0;
        $data['balance']    = $data['grand_total'];
        $data['number']     = $this->nextNumber($data['brand_id'], $data['invoice_type']);

        $invoice = DB::transaction(function () use ($data, $items) {
            $invoice = Invoice::create($data);
            foreach ($items as $i => $row) {
                $invoice->items()->create($this->prepareItem($row, $i));
            }

            // If this invoice came from a quotation, mark the quotation converted
            // and (if the quotation came from a lead) close the lead loop.
            if (! empty($invoice->quotation_id)) {
                $quotation = Quotation::find($invoice->quotation_id);
                if ($quotation && $quotation->status !== 'converted') {
                    $quotation->forceFill(['status' => 'converted'])->save();

                    if ($quotation->lead_id) {
                        $lead = Lead::find($quotation->lead_id);
                        if ($lead && ! in_array($lead->status, ['won','converted','lost'], true)) {
                            $lead->forceFill(['status' => 'converted'])->save();
                        }
                    }
                }
            }

            return $invoice;
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} created.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['brand', 'client', 'items.service:id,name', 'payments', 'receipts',
                        'preparedBy:id,name', 'approvedBy:id,name',
                        'sourceProforma:id,number,invoice_type,status',
                        'taxInvoice:id,number,invoice_type,status,source_proforma_id']);
        return view('invoices.show', [
            'invoice'  => $invoice,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        $invoice->load('items');
        return view('invoices.form', [
            'invoice'     => $invoice,
            'items'       => $invoice->items->map(fn ($i) => $i->only(['id','service_id','name','description','unit','quantity','unit_price','discount','tax_rate']))->all(),
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color','payment_instructions','default_terms']),
            'clients'     => Client::orderBy('name')->get(['id','name','phone']),
            'services'    => Service::where('is_active', true)->orderBy('name')->get(['id','name','brand_id','default_price','unit','tax_rate']),
            'events'      => InviteProEvent::orderByDesc('event_date')->get(['id','number','name','brand_id','client_id']),
            'statuses'    => self::STATUSES,
            'types'       => self::TYPES,
            'allocations' => self::ALLOCATIONS,
        ]);
    }

    public function update(InvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $data  = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $this->resolveAllocatable($data);

        $totals = $this->calculateTotals($items);
        $data = array_merge($data, $totals);
        $data['balance'] = max(0, round($data['grand_total'] - (float) $invoice->paid_total, 2));

        DB::transaction(function () use ($invoice, $data, $items) {
            $invoice->update($data);
            $invoice->items()->delete();
            foreach ($items as $i => $row) {
                $invoice->items()->create($this->prepareItem($row, $i));
            }
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} updated.");
    }

    public function printable(Invoice $invoice): View
    {
        $invoice->load(['brand', 'client', 'items.service:id,name']);
        return view('invoices.print', ['invoice' => $invoice]);
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $number = $invoice->number;
        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('success', "Invoice {$number} archived.");
    }

    private function resolveAllocatable(array &$data): void
    {
        $eventId = $data['event_id'] ?? null;
        unset($data['event_id']);

        if (($data['allocation_type'] ?? null) === 'invitepro_event' && $eventId) {
            $data['allocatable_type'] = InviteProEvent::class;
            $data['allocatable_id']   = (int) $eventId;
        } else {
            $data['allocatable_type'] = null;
            $data['allocatable_id']   = null;
        }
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

            $line   = max(0, ($qty * $price) - $disc);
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

    private function nextNumber(int $brandId, string $type): string
    {
        $brand = Brand::find($brandId);
        $prefix = $type === 'proforma'
            ? ($brand?->proforma_prefix ?: 'PI')
            : ($brand?->invoice_prefix ?: 'INV');
        $year = date('Y');
        $count = Invoice::where('brand_id', $brandId)
            ->where('invoice_type', $type)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
