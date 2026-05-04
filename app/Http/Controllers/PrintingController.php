<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrintingJobRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\PrintingJob;
use App\Models\PrintingJobMaterial;
use App\Models\Service;
use App\Models\Staff;
use App\Models\StockItem;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrintingController extends Controller
{
    private const STATUSES = [
        'new_request'             => 'New request',
        'quotation_sent'          => 'Quotation sent',
        'awaiting_payment'        => 'Awaiting payment',
        'design'                  => 'Design',
        'awaiting_approval'       => 'Awaiting approval',
        'approved'                => 'Approved',
        'materials_reserved'      => 'Materials reserved',
        'in_production'           => 'In production',
        'ready_delivery'          => 'Ready for delivery',
        'installation_scheduled'  => 'Installation scheduled',
        'installed'               => 'Installed',
        'awaiting_final_payment'  => 'Awaiting final payment',
        'closed'                  => 'Closed',
        'cancelled'               => 'Cancelled',
    ];

    private const PRIORITIES = [
        'normal'  => 'Normal',
        'urgent'  => 'Urgent',
        'express' => 'Express',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');
        $priority = $request->query('priority');

        $jobs = PrintingJob::query()
            ->with(['brand:id,name,color', 'client:id,name', 'designer:id,full_name', 'productionStaff:id,full_name', 'installer:id,full_name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('title', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($priority, fn ($qb, $p) => $qb->where('priority', $p))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'    => PrintingJob::count(),
            'open'     => PrintingJob::whereNotIn('status', ['closed','cancelled'])->count(),
            'revenue'  => (float) PrintingJob::sum('selling_price'),
            'profit'   => (float) PrintingJob::sum('expected_profit'),
        ];

        return view('printing.index', [
            'jobs'       => $jobs,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'    => compact('q', 'brandId', 'status', 'priority'),
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'totals'     => $totals,
        ]);
    }

    public function create(): View
    {
        $job = new PrintingJob([
            'priority'              => 'normal',
            'status'                => 'new_request',
            'quantity'              => 1,
            'design_required'       => true,
            'installation_required' => false,
            'delivery_required'     => false,
        ]);

        return view('printing.form', $this->formData($job));
    }

    public function store(PrintingJobRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data = array_merge($data, $this->computeCosts($data));
        $data['number'] = $this->nextNumber($data['brand_id']);

        $job = PrintingJob::create($data);
        $this->syncOutsourcedExpense($job, $request->user()?->id);

        return redirect()
            ->route('printing.show', $job)
            ->with('success', "Printing job {$job->number} created.");
    }

    public function show(PrintingJob $job): View
    {
        $job->load(['brand', 'client', 'service:id,name', 'designer:id,full_name', 'productionStaff:id,full_name', 'installer:id,full_name',
                    'materials.item:id,name,sku,unit,on_hand,brand_id', 'materials.consumedBy:id,name']);

        $stockOptions = StockItem::query()
            ->where('is_active', true)
            ->when($job->brand_id, fn ($q) => $q->where(function ($w) use ($job) {
                $w->whereNull('brand_id')->orWhere('brand_id', $job->brand_id);
            }))
            ->orderBy('name')
            ->get(['id','name','sku','unit','on_hand']);

        return view('printing.show', [
            'job'          => $job,
            'statuses'     => self::STATUSES,
            'priorities'   => self::PRIORITIES,
            'stockOptions' => $stockOptions,
        ]);
    }

    public function planMaterial(Request $request, PrintingJob $job): RedirectResponse
    {
        $data = $request->validate([
            'stock_item_id'    => ['required', 'exists:stock_items,id'],
            'quantity_planned' => ['required', 'numeric', 'min:0.001'],
            'note'             => ['nullable', 'string', 'max:500'],
        ]);

        PrintingJobMaterial::updateOrCreate(
            ['printing_job_id' => $job->id, 'stock_item_id' => $data['stock_item_id']],
            ['quantity_planned' => $data['quantity_planned'], 'note' => $data['note'] ?? null],
        );

        return back()->with('success', 'Material planned.');
    }

    public function consumeMaterial(Request $request, PrintingJob $job, PrintingJobMaterial $material, StockService $stock): RedirectResponse
    {
        if ($material->printing_job_id !== $job->id) {
            abort(404);
        }
        $data = $request->validate([
            'quantity_consumed' => ['required', 'numeric', 'min:0.001'],
        ]);

        $item = $material->item;

        // Cross-brand guard: stock item brand must match the job's brand (or be global / null).
        if ($item && $item->brand_id !== null && $job->brand_id !== null && (int) $item->brand_id !== (int) $job->brand_id) {
            abort(403, 'Stock item belongs to a different brand than this job.');
        }

        $already = (float) $material->quantity_consumed;
        $delta   = (float) $data['quantity_consumed'] - $already;

        if (abs($delta) < 0.001) {
            return back()->with('error', 'Consumed quantity is unchanged.');
        }

        if ($delta > 0 && (float) $item->on_hand < $delta) {
            return back()->with('error', "Insufficient stock: only " . rtrim(rtrim(number_format((float) $item->on_hand, 3), '0'), '.') . " {$item->unit} on hand.");
        }

        $stock->consume($item, $delta, $material, "Consumed for printing job {$job->number}", $request->user()?->id);

        $material->forceFill([
            'quantity_consumed' => (float) $data['quantity_consumed'],
            'consumed_at'       => now(),
            'consumed_by_id'    => $request->user()?->id,
        ])->save();

        return back()->with('success', "Updated consumption to {$data['quantity_consumed']} {$item->unit} of {$item->name}.");
    }

    public function removeMaterial(PrintingJob $job, PrintingJobMaterial $material): RedirectResponse
    {
        if ($material->printing_job_id !== $job->id) {
            abort(404);
        }
        if ((float) $material->quantity_consumed > 0) {
            return back()->with('error', 'Cannot remove a material that has been consumed (would orphan stock movements).');
        }
        $material->delete();
        return back()->with('success', 'Material removed from plan.');
    }

    public function edit(PrintingJob $job): View
    {
        return view('printing.form', $this->formData($job));
    }

    public function update(PrintingJobRequest $request, PrintingJob $job): RedirectResponse
    {
        $data = $request->validated();
        $data = array_merge($data, $this->computeCosts($data));

        $job->update($data);
        $this->syncOutsourcedExpense($job, $request->user()?->id);

        return redirect()
            ->route('printing.show', $job)
            ->with('success', "Printing job {$job->number} updated.");
    }

    public function destroy(PrintingJob $job): RedirectResponse
    {
        $number = $job->number;
        $job->delete();

        return redirect()
            ->route('printing.index')
            ->with('success', "Printing job {$number} archived.");
    }

    /** @return array<string,float> */
    private function computeCosts(array $data): array
    {
        $isOutsourced = ($data['fulfillment'] ?? 'in_house') === 'outsourced';

        if ($isOutsourced) {
            $outsourced = (float) ($data['outsourced_cost'] ?? 0);
            $sellingPrice = (float) ($data['selling_price'] ?? 0);
            $totalCost = round($outsourced, 2);
            return [
                'material_cost'     => 0,
                'labour_cost'       => 0,
                'transport_cost'    => 0,
                'design_cost'       => 0,
                'installation_cost' => 0,
                'other_cost'        => $outsourced, // bookkeep under "other" so existing reports still tally
                'total_cost'        => $totalCost,
                'selling_price'     => $sellingPrice,
                'expected_profit'   => round($sellingPrice - $totalCost, 2),
            ];
        }

        $material     = (float) ($data['material_cost']     ?? 0);
        $labour       = (float) ($data['labour_cost']       ?? 0);
        $transport    = (float) ($data['transport_cost']    ?? 0);
        $design       = (float) ($data['design_cost']       ?? 0);
        $installation = (float) ($data['installation_cost'] ?? 0);
        $other        = (float) ($data['other_cost']        ?? 0);
        $sellingPrice = (float) ($data['selling_price']     ?? 0);

        $totalCost = round($material + $labour + $transport + $design + $installation + $other, 2);
        $profit    = round($sellingPrice - $totalCost, 2);

        return [
            'material_cost'     => $material,
            'labour_cost'       => $labour,
            'transport_cost'    => $transport,
            'design_cost'       => $design,
            'installation_cost' => $installation,
            'other_cost'        => $other,
            'total_cost'        => $totalCost,
            'selling_price'     => $sellingPrice,
            'expected_profit'   => $profit,
        ];
    }

    /**
     * Sync an Expense for an outsourced printing job. Idempotent: creates one,
     * updates it on cost/supplier change, and removes it when the job flips to in-house.
     */
    private function syncOutsourcedExpense(PrintingJob $job, ?int $userId): void
    {
        if (! $job->isOutsourced() || ! $job->outsourced_supplier_id || ! $job->outsourced_cost) {
            // Cleanup: if previously outsourced, drop the linked expense.
            if ($job->outsourced_expense_id) {
                \App\Models\Expense::where('id', $job->outsourced_expense_id)->delete();
                $job->forceFill(['outsourced_expense_id' => null])->saveQuietly();
            }
            return;
        }

        $payload = [
            'brand_id'         => $job->brand_id,
            'supplier_id'      => $job->outsourced_supplier_id,
            'client_id'        => $job->client_id,
            'requested_by_id'  => $userId,
            'expense_type'     => 'supplier_bill',
            'allocation_type'  => 'printing_job',
            'allocatable_type' => PrintingJob::class,
            'allocatable_id'   => $job->id,
            'expense_date'     => now()->toDateString(),
            'description'      => "Outsourced printing for job {$job->number}: {$job->title}",
            'amount'           => $job->outsourced_cost,
            'balance'          => $job->outsourced_cost,
            'paid_amount'      => 0,
            'currency'         => 'TZS',
            'status'           => 'pending_approval',
            'payment_reference'=> $job->outsourced_invoice_ref,
        ];

        if ($job->outsourced_expense_id && $existing = \App\Models\Expense::find($job->outsourced_expense_id)) {
            $existing->update($payload);
        } else {
            $payload['number'] = 'EXP-' . str_pad((string)((int) (\App\Models\Expense::withTrashed()->max('id') ?? 0) + 1), 6, '0', STR_PAD_LEFT);
            $expense = \App\Models\Expense::create($payload);
            $job->forceFill(['outsourced_expense_id' => $expense->id])->saveQuietly();
        }
    }

    private function formData(PrintingJob $job): array
    {
        return [
            'job'        => $job,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'    => Client::orderBy('name')->get(['id','name','phone']),
            'services'   => Service::where('is_active', true)
                ->where('service_type', 'printing_job')
                ->orderBy('name')->get(['id','name','brand_id','default_price','unit']),
            'staff'      => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name','position']),
            'suppliers'  => \App\Models\Supplier::where('is_active', true)->orderBy('name')->get(['id','name']),
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
        ];
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'PRINT') . '-JOB';
        $year   = date('Y');
        $count  = PrintingJob::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
