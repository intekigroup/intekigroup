<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringExpenseRequest;
use App\Models\Brand;
use App\Models\ExpenseCategory;
use App\Models\RecurringExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecurringExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');

        $items = RecurringExpense::query()
            ->with(['brand:id,name,color', 'category:id,name'])
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status === 'active',   fn ($qb) => $qb->where('is_active', true))
            ->when($status === 'inactive', fn ($qb) => $qb->where('is_active', false))
            ->when($status === 'due',      fn ($qb) => $qb->where('is_active', true)->whereDate('next_run_at', '<=', now()))
            ->orderBy('next_run_at')
            ->paginate(20)
            ->withQueryString();

        return view('recurring-expenses.index', [
            'items'   => $items,
            'brands'  => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters' => compact('brandId', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('recurring-expenses.form', [
            'item'       => new RecurringExpense([
                'frequency'            => 'monthly',
                'auto_create'          => true,
                'auto_mark_paid'       => false,
                'is_active'            => true,
                'reminder_days_before' => 3,
                'start_date'           => now()->toDateString(),
                'next_run_at'          => now()->toDateString(),
            ]),
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(['id','name','group']),
        ]);
    }

    public function store(RecurringExpenseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['next_run_at'] = $data['next_run_at'] ?? $data['start_date'];

        $item = RecurringExpense::create($data);

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', "Recurring expense \"{$item->name}\" scheduled.");
    }

    public function edit(RecurringExpense $recurring_expense): View
    {
        return view('recurring-expenses.form', [
            'item'       => $recurring_expense,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(['id','name','group']),
        ]);
    }

    public function update(RecurringExpenseRequest $request, RecurringExpense $recurring_expense): RedirectResponse
    {
        $recurring_expense->update($request->validated());

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', "Recurring expense \"{$recurring_expense->name}\" updated.");
    }

    public function destroy(RecurringExpense $recurring_expense): RedirectResponse
    {
        $name = $recurring_expense->name;
        $recurring_expense->delete();

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', "Recurring expense \"{$name}\" removed.");
    }

    public function runNow(RecurringExpense $recurring_expense, Request $request): RedirectResponse
    {
        if (! $recurring_expense->is_active) {
            return back()->with('error', "Cannot run an inactive recurring expense.");
        }

        $expense = $recurring_expense->generate($request->user()?->id);

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', "Generated expense {$expense->number} from \"{$recurring_expense->name}\". Next run: " . $recurring_expense->fresh()->next_run_at?->format('Y-m-d') . '.');
    }
}
