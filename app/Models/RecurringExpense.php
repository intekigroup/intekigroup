<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RecurringExpense extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id', 'category_id', 'name', 'amount',
        'frequency', 'start_date', 'end_date', 'next_run_at',
        'auto_create', 'auto_mark_paid', 'is_active', 'reminder_days_before',
    ];

    protected $casts = [
        'start_date'           => 'date',
        'end_date'             => 'date',
        'next_run_at'          => 'date',
        'amount'               => 'decimal:2',
        'auto_create'          => 'boolean',
        'auto_mark_paid'       => 'boolean',
        'is_active'            => 'boolean',
        'reminder_days_before' => 'integer',
    ];

    public const FREQUENCIES = [
        'weekly'      => 'Weekly',
        'biweekly'    => 'Bi-weekly',
        'monthly'     => 'Monthly',
        'quarterly'   => 'Quarterly',
        'semiannual'  => 'Semi-annual',
        'annual'      => 'Annual',
    ];

    public function brand(): BelongsTo    { return $this->belongsTo(Brand::class); }
    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class, 'category_id'); }

    public function isDue(?Carbon $on = null): bool
    {
        $on = $on ?? Carbon::today();
        if (! $this->is_active) return false;
        if (! $this->next_run_at) return false;
        if ($this->end_date && $on->gt($this->end_date)) return false;
        return $on->gte($this->next_run_at);
    }

    public function advanceNextRun(): void
    {
        $this->next_run_at = $this->computeNextRun(Carbon::parse($this->next_run_at));
        $this->save();
    }

    public function computeNextRun(Carbon $from): Carbon
    {
        return match ($this->frequency) {
            'weekly'     => $from->copy()->addWeek(),
            'biweekly'   => $from->copy()->addWeeks(2),
            'quarterly'  => $from->copy()->addMonthsNoOverflow(3),
            'semiannual' => $from->copy()->addMonthsNoOverflow(6),
            'annual'     => $from->copy()->addYear(),
            default      => $from->copy()->addMonthNoOverflow(),
        };
    }

    public function generate(?int $userId = null): Expense
    {
        $cycleDate = $this->next_run_at ? Carbon::parse($this->next_run_at) : Carbon::today();

        $expense = Expense::create([
            'number'          => $this->nextExpenseNumber(),
            'brand_id'        => $this->brand_id,
            'category_id'     => $this->category_id,
            'requested_by_id' => $userId,
            'expense_type'    => 'recurring',
            'allocation_type' => 'general',
            'expense_date'    => $cycleDate->toDateString(),
            'description'     => $this->name . ' (' . $cycleDate->format('M Y') . ')',
            'amount'          => $this->amount,
            'balance'         => $this->auto_mark_paid ? 0 : $this->amount,
            'paid_amount'     => $this->auto_mark_paid ? $this->amount : 0,
            'currency'        => 'TZS',
            'status'          => $this->auto_mark_paid ? 'paid' : 'pending_approval',
            'payment_date'    => $this->auto_mark_paid ? $cycleDate->toDateString() : null,
            'notes'           => 'Auto-generated from recurring expense #' . $this->id,
        ]);

        $this->advanceNextRun();

        return $expense;
    }

    private function nextExpenseNumber(): string
    {
        $next = (int) (Expense::withTrashed()->max('id') ?? 0) + 1;
        return 'EXP-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
