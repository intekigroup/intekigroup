<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockItemRequest;
use App\Models\Brand;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public const CATEGORIES = [
        'paper'    => 'Paper',
        'vinyl'    => 'Vinyl',
        'ink'      => 'Ink',
        'board'    => 'Board / substrate',
        'fabric'   => 'Fabric / apparel',
        'hardware' => 'Hardware',
        'other'    => 'Other',
    ];

    public const UNITS = ['pcs','m','sqm','kg','ream','roll','litre'];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $cat     = $request->query('category');
        $low     = $request->boolean('low');

        $items = StockItem::query()
            ->with(['brand:id,name,color', 'supplier:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $b) => $qb->where('brand_id', $b))
            ->when($cat,     fn ($qb, $c) => $qb->where('category', $c))
            ->when($low,     fn ($qb)     => $qb->whereColumn('on_hand', '<=', 'reorder_threshold')->where('reorder_threshold', '>', 0))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $kpis = [
            'total_items' => StockItem::count(),
            'low_stock'   => StockItem::whereColumn('on_hand', '<=', 'reorder_threshold')->where('reorder_threshold', '>', 0)->count(),
            'total_value' => (float) StockItem::selectRaw('SUM(on_hand * cost_price) as v')->value('v'),
        ];

        return view('stock.index', [
            'items'      => $items,
            'kpis'       => $kpis,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'categories' => self::CATEGORIES,
            'filters'    => compact('q','brandId','cat','low'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('stock.form', $this->formData(new StockItem([
            'brand_id'          => $request->user()?->default_brand_id,
            'unit'              => 'pcs',
            'is_active'         => true,
            'on_hand'           => 0,
            'reorder_threshold' => 0,
            'cost_price'        => 0,
        ])));
    }

    public function store(StockItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['on_hand'] = 0; // start at zero; receive stock to populate
        $item = StockItem::create($data);

        return redirect()->route('stock.show', $item)->with('success', "Stock item \"{$item->name}\" created. Use Receive stock to add quantity.");
    }

    public function show(StockItem $stock): View
    {
        $stock->load(['brand:id,name,color', 'supplier:id,name']);
        $movements = $stock->movements()
            ->with('user:id,name')
            ->latest('id')
            ->paginate(30);

        return view('stock.show', [
            'item'      => $stock,
            'movements' => $movements,
            'units'     => self::UNITS,
        ]);
    }

    public function edit(StockItem $stock): View
    {
        return view('stock.form', $this->formData($stock));
    }

    public function update(StockItemRequest $request, StockItem $stock): RedirectResponse
    {
        $data = $request->validated();
        unset($data['on_hand']); // never editable here — must go through movements
        $stock->update($data);

        return redirect()->route('stock.show', $stock)->with('success', "Stock item \"{$stock->name}\" updated.");
    }

    public function destroy(StockItem $stock): RedirectResponse
    {
        $name = $stock->name;
        $stock->delete();
        return redirect()->route('stock.index')->with('success', "Stock item \"{$name}\" removed.");
    }

    public function receive(Request $request, StockItem $stock, StockService $svc): RedirectResponse
    {
        $data = $request->validate([
            'quantity'  => ['required', 'numeric', 'min:0.001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note'      => ['nullable', 'string', 'max:1000'],
        ]);
        $svc->receive($stock, (float) $data['quantity'], $data['unit_cost'] ?? null,
                      $data['reference'] ?? null, $data['note'] ?? null, $request->user()?->id);
        return back()->with('success', "Received {$data['quantity']} {$stock->unit} of {$stock->name}.");
    }

    public function adjust(Request $request, StockItem $stock, StockService $svc): RedirectResponse
    {
        $data = $request->validate([
            'delta' => ['required', 'numeric', 'not_in:0'],
            'note'  => ['required', 'string', 'max:1000'],
        ]);
        $svc->adjust($stock, (float) $data['delta'], $data['note'], $request->user()?->id);
        return back()->with('success', "Adjusted {$stock->name} by {$data['delta']} {$stock->unit}.");
    }

    private function formData(StockItem $item): array
    {
        return [
            'item'       => $item,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'suppliers'  => Supplier::where('is_active', true)->orderBy('name')->get(['id','name']),
            'categories' => self::CATEGORIES,
            'units'      => self::UNITS,
        ];
    }
}
