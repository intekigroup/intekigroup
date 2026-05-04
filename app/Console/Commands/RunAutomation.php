<?php

namespace App\Console\Commands;

use App\Models\AutomationRule;
use App\Services\AutomationEngine;
use Illuminate\Console\Command;

class RunAutomation extends Command
{
    protected $signature = 'automation:run
                            {--rule= : Run only one rule by id}
                            {--dry-run : Report candidates without writing}';

    protected $description = 'Run all active automation rules (or a specific one)';

    public function handle(AutomationEngine $engine): int
    {
        $dry = (bool) $this->option('dry-run');

        $query = AutomationRule::query()->where('is_active', true);
        if ($id = $this->option('rule')) {
            $query->where('id', (int) $id);
        }
        $rules = $query->orderBy('id')->get();

        if ($rules->isEmpty()) {
            $this->info('No active rules to run.');
            return self::SUCCESS;
        }

        foreach ($rules as $rule) {
            $r = $engine->run($rule, $dry);
            $this->line(sprintf(
                '[%s] %s — candidates=%d applied=%d skipped=%d failed=%d',
                $dry ? 'dry' : 'run',
                $rule->name,
                $r['candidates'], $r['applied'], $r['skipped'], $r['failed']
            ));
        }

        return self::SUCCESS;
    }
}
