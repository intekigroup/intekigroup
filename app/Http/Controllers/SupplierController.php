<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Brand;
use App\Models\Supplier;
use App\Scopes\BrandScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $status  = $request->query('status');
        $brandId = $request->query('brand_id');

        $allowed = BrandScope::userAllowedBrandIds($request->user());

        $suppliers = Supplier::query()
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($status === 'active',   fn ($qb) => $qb->where('is_active', true))
            ->when($status === 'inactive', fn ($qb) => $qb->where('is_active', false))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($allowed !== null, fn ($qb) => $qb->where(function ($w) use ($allowed) {
                $w->whereNull('brand_id')->orWhereIn('brand_id', $allowed);
            }))
            ->with('brand:id,name,color')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'   => compact('q', 'status', 'brandId'),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', [
            'supplier' => new Supplier(['is_active' => true]),
        ]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} created.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', [
            'supplier' => $supplier,
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} updated.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $name = $supplier->name;
        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier {$name} removed.");
    }
}
