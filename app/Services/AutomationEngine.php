<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\CommunicationMessage;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\RecurringExpense;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutomationEngine
{
    /**
     * Run a single rule. Returns the run summary.
     *
     * @return array{candidates:int,applied:int,skipped:int,failed:int,summary:string}
     */
    public function run(AutomationRule $rule, bool $dry = false): array
    {
        $candidates = $this->resolveCandidates($rule);

        $applied = 0; $skipped = 0; $failed = 0;
        $notes = [];

        foreach ($candidates as $subject) {
            try {
                if ($this->alreadyActedOn($rule, $subject)) {
                    $skipped++;
                    continue;
                }

                if (! $dry) {
                    $this->applyAction($rule, $subject);
                }
                $applied++;
                $notes[] = $this->describe($subject);
            } catch (\Throwable $e) {
                $failed++;
                $notes[] = 'ERR: ' . $e->getMessage();
            }
        }

        $summary = trim(($dry ? '[dry-run] ' : '') . implode(' · ', array_slice($notes, 0, 10)));
        if (count($notes) > 10) $summary .= ' · …';

        if (! $dry) {
            AutomationRun::create([
                'rule_id'    => $rule->id,
                'ran_at'     => now(),
                'candidates' => count($candidates),
                'applied'    => $applied,
                'skipped'    => $skipped,
                'failed'     => $failed,
                'summary'    => $summary,
            ]);
            $rule->forceFill([
                'last_run_at' => now(),
                'run_count'   => $rule->run_count + 1,
            ])->save();
        }

        return [
            'candidates' => count($candidates),
            'applied'    => $applied,
            'skipped'    => $skipped,
            'failed'     => $failed,
            'summary'    => $summary,
        ];
    }

    /** @return array<object> */
    private function resolveCandidates(AutomationRule $rule): array
    {
        $cfg   = $rule->trigger_config ?? [];
        $today = Carbon::today();

        return match ($rule->trigger) {
            'invoice.overdue' => Invoice::query()
                ->whereIn('status', ['sent','partial','approved','overdue'])
                ->whereDate('due_date', '<', $today)
                ->where('balance', '>', 0)
                ->when($rule->brand_id, fn ($q) => $q->where('brand_id', $rule->brand_id))
                ->limit(200)->get()->all(),

            'task.overdue' => Task::query()
                ->whereNotIn('status', ['completed','cancelled'])
                ->whereDate('due_date', '<', $today)
                ->when($rule->brand_id, fn ($q) => $q->where('brand_id', $rule->brand_id))
                ->limit(200)->get()->all(),

            'lead.untouched' => Lead::query()
                ->whereNotIn('status', ['won','lost','closed'])
                ->where(function ($q) use ($today, $cfg) {
                    $days = max(1, (int) ($cfg['days'] ?? 7));
                    $q->whereNull('next_followup_at')
                      ->orWhereDate('next_followup_at', '<', $today->copy()->subDays($days));
                })
                ->when($rule->brand_id, fn ($q) => $q->where('brand_id', $rule->brand_id))
                ->limit(200)->get()->all(),

            'recurring.due' => RecurringExpense::query()
                ->where('is_active', true)
                ->whereDate('next_run_at', '<=', $today)
                ->when($rule->brand_id, fn ($q) => $q->where('brand_id', $rule->brand_id))
                ->limit(200)->get()->all(),

            default => [],
        };
    }

    /** Skip if already-acted-today (dedupe). */
    private function alreadyActedOn(AutomationRule $rule, object $subject): bool
    {
        if ($rule->action !== 'log_communication') return false;

        $today = Carbon::today();
        return CommunicationMessage::query()
            ->where('related_type', $subject::class)
            ->where('related_id', $subject->id)
            ->whereDate('created_at', $today)
            ->where('template', 'auto:rule_' . $rule->id)
            ->exists();
    }

    private function applyAction(AutomationRule $rule, object $subject): void
    {
        $cfg = $rule->action_config ?? [];

        match ($rule->action) {
            'log_communication' => $this->actLogCommunication($rule, $subject, $cfg),
            'create_task'       => $this->actCreateTask($rule, $subject, $cfg),
            'mark_status'       => $this->actMarkStatus($subject, $cfg),
            default             => null,
        };
    }

    private function actLogCommunication(AutomationRule $rule, object $subject, array $cfg): void
    {
        $brandId   = $rule->brand_id ?? ($subject->brand_id ?? null);
        $clientId  = $subject->client_id ?? null;
        $recipient = null;

        if (method_exists($subject, 'client') && $client = $subject->client) {
            $recipient = $client->whatsapp ?: $client->phone;
        }

        $body = $this->renderTemplate($cfg['body'] ?? 'Reminder regarding {subject_label}', $subject);

        DB::transaction(function () use ($rule, $subject, $cfg, $brandId, $clientId, $recipient, $body) {
            CommunicationMessage::create([
                'brand_id'     => $brandId,
                'client_id'    => $clientId,
                'user_id'      => $rule->created_by_id,
                'related_type' => $subject::class,
                'related_id'   => $subject->id,
                'channel'      => $cfg['channel'] ?? 'whatsapp',
                'direction'    => 'out',
                'recipient'    => $recipient,
                'template'     => 'auto:rule_' . $rule->id,
                'subject'      => $cfg['subject'] ?? null,
                'body'         => $body,
                'message_type' => $cfg['message_type'] ?? 'reminder',
                'status'       => 'queued',
            ]);
        });
    }

    private function actCreateTask(AutomationRule $rule, object $subject, array $cfg): void
    {
        $title       = $this->renderTemplate($cfg['title'] ?? 'Follow up on {subject_label}', $subject);
        $description = $this->renderTemplate($cfg['description'] ?? '', $subject);

        Task::create([
            'brand_id'       => $rule->brand_id ?? ($subject->brand_id ?? null),
            'client_id'      => $subject->client_id ?? null,
            'assigned_to_id' => $cfg['assigned_to_id'] ?? null,
            'created_by_id'  => $rule->created_by_id,
            'related_type'   => $subject::class,
            'related_id'     => $subject->id,
            'title'          => $title,
            'description'    => $description ?: null,
            'priority'       => $cfg['priority'] ?? 'high',
            'status'         => 'todo',
            'due_date'       => Carbon::today()->addDays((int) ($cfg['due_in_days'] ?? 1))->toDateString(),
        ]);
    }

    private const ALLOWED_STATUSES = [
        \App\Models\Invoice::class       => ['draft','sent','viewed','partial','paid','overdue','cancelled','refunded','written_off'],
        \App\Models\Lead::class          => ['new','contacted','requirements','quotation_needed','quotation_sent','negotiation','won','lost','dormant','converted'],
        \App\Models\Task::class          => ['todo','in_progress','waiting_client','waiting_approval','completed','cancelled'],
        \App\Models\RecurringExpense::class => ['active','paused','cancelled'],
    ];

    private function actMarkStatus(object $subject, array $cfg): void
    {
        if (! isset($cfg['status']) || ! isset($subject->status)) return;

        $newStatus = (string) $cfg['status'];
        $whitelist = self::ALLOWED_STATUSES[$subject::class] ?? null;

        if ($whitelist && ! in_array($newStatus, $whitelist, true)) {
            \Illuminate\Support\Facades\Log::warning('automation.mark_status.invalid', [
                'subject' => $subject::class,
                'id'      => $subject->id ?? null,
                'rejected_status' => $newStatus,
                'allowed' => $whitelist,
            ]);
            return;
        }

        if ($subject->status === $newStatus) return;

        $subject->forceFill(['status' => $newStatus])->save();
    }

    private function renderTemplate(string $tpl, object $subject): string
    {
        $vars = [
            '{subject_label}' => $this->describe($subject),
            '{client_name}'   => $subject->client?->name ?? '',
            '{brand_name}'    => $subject->brand?->name ?? '',
            '{due_date}'      => isset($subject->due_date) ? Carbon::parse($subject->due_date)->format('Y-m-d') : '',
            '{amount}'        => isset($subject->balance) ? 'TZS ' . number_format((float) $subject->balance) : '',
            '{number}'        => $subject->number ?? $subject->lead_code ?? ('#' . ($subject->id ?? '')),
        ];
        return strtr($tpl, $vars);
    }

    private function describe(object $subject): string
    {
        return Str::afterLast($subject::class, '\\') . ' ' . ($subject->number ?? $subject->lead_code ?? $subject->title ?? ('#' . $subject->id));
    }
}
