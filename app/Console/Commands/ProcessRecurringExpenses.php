<?php

namespace App\Console\Commands;

use App\Models\RecurringExpense;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ProcessRecurringExpenses extends Command
{
    protected $signature = 'expenses:process-recurring
                            {--dry-run : Report which schedules are due without creating expenses}';

    protected $description = 'Generate expense rows for all due, auto-create recurring schedules';

    public function handle(): int
    {
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');

        $due = RecurringExpense::query()
            ->where('is_active', true)
            ->where('auto_create', true)
            ->whereNotNull('next_run_at')
            ->whereDate('next_run_at', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->get();

        if ($due->isEmpty()) {
            $this->info('No recurring expenses are due today (' . $today->toDateString() . ').');
            return self::SUCCESS;
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Processing {$due->count()} due schedule(s)…");

        $created = 0;
        foreach ($due as $r) {
            // Catch up if many cycles have passed since last run.
            $iterations = 0;
            while ($r->isDue($today) && $iterations < 24) {
                if ($dry) {
                    $this->line("  - would generate \"{$r->name}\" for brand #{$r->brand_id} amount {$r->amount} (next_run_at={$r->next_run_at->toDateString()})");
                    $r->next_run_at = $r->computeNextRun($r->next_run_at);
                } else {
                    $expense = $r->generate();
                    $this->line("  + {$expense->number}  {$r->name}  TZS " . number_format((float) $expense->amount));
                    $created++;
                    $r->refresh();
                }
                $iterations++;
            }
        }

        $this->info($dry ? '[dry-run] complete.' : "Generated {$created} expense row(s).");
        return self::SUCCESS;
    }
}
