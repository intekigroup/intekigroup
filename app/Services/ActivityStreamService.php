<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ActivityStreamService
{
    /**
     * Build a unified timeline for one record.
     * Subject can be Client, Invoice, Project — others fall back to subject-only.
     */
    public function build(Model $subject, int $limit = 30): Collection
    {
        $events = collect();

        // 1. Audit entries against this subject
        AuditLog::query()
            ->where('subject_type', $subject::class)
            ->where('subject_id', $subject->getKey())
            ->with('user:id,name')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->each(function (AuditLog $a) use ($events) {
                $events->push([
                    'when'   => $a->created_at,
                    'kind'   => 'audit',
                    'action' => $a->action,
                    'actor'  => $a->user?->name ?? 'System',
                    'title'  => ucfirst($a->action) . ' ' . class_basename($a->subject_type ?? ''),
                    'body'   => $this->renderChanges($a->changes),
                    'link'   => null,
                ]);
            });

        // 2. Communications related to this subject
        $commQuery = CommunicationMessage::query()
            ->where(function ($q) use ($subject) {
                $q->where(function ($w) use ($subject) {
                    $w->where('related_type', $subject::class)->where('related_id', $subject->getKey());
                });
                if ($subject instanceof Client) {
                    $q->orWhere('client_id', $subject->getKey());
                } elseif ($subject instanceof Invoice && $subject->client_id) {
                    // Show invoice-targeted comms (related polymorph) for this invoice
                }
            });

        $commQuery->with(['user:id,name', 'client:id,name'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->each(function (CommunicationMessage $c) use ($events) {
                $events->push([
                    'when'   => $c->sent_at ?? $c->created_at,
                    'kind'   => 'comm',
                    'action' => $c->direction,
                    'actor'  => $c->user?->name ?? ($c->direction === 'in' ? ($c->client?->name ?? 'Client') : 'System'),
                    'title'  => ($c->direction === 'in' ? 'Inbound ' : 'Outbound ') . $c->channel . ' · ' . ($c->subject ?? $c->message_type),
                    'body'   => \Illuminate\Support\Str::limit((string) $c->body, 240),
                    'link'   => route('communications.show', $c),
                ]);
            });

        // 3. Tasks related to this subject (and to its client if invoice/project)
        Task::query()
            ->where(function ($q) use ($subject) {
                $q->where(function ($w) use ($subject) {
                    $w->where('related_type', $subject::class)->where('related_id', $subject->getKey());
                });
                if ($subject instanceof Client) {
                    $q->orWhere('client_id', $subject->getKey());
                } elseif (($subject instanceof Invoice || $subject instanceof Project) && $subject->client_id) {
                    $q->orWhere('client_id', $subject->client_id);
                }
            })
            ->with(['assignedTo:id,name', 'createdBy:id,name'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->each(function (Task $t) use ($events) {
                $events->push([
                    'when'   => $t->created_at,
                    'kind'   => 'task',
                    'action' => $t->status,
                    'actor'  => $t->createdBy?->name ?? '—',
                    'title'  => 'Task · ' . $t->title,
                    'body'   => 'Assigned to ' . ($t->assignedTo?->name ?? 'no one') . ' · ' . ($t->due_date ? 'due ' . $t->due_date->format('Y-m-d') : 'no due') . ' · status ' . $t->status,
                    'link'   => route('tasks.show', $t),
                ]);
            });

        // 4. Payments + receipts on this subject if it's a Client or Invoice
        $invoiceIds = collect();
        if ($subject instanceof Invoice) $invoiceIds->push($subject->id);
        if ($subject instanceof Client) {
            Invoice::where('client_id', $subject->id)->pluck('id')->each(fn ($id) => $invoiceIds->push($id));
        }
        if ($invoiceIds->isNotEmpty()) {
            Payment::query()
                ->whereIn('invoice_id', $invoiceIds)
                ->with(['invoice:id,number'])
                ->latest('id')->limit($limit)
                ->get()
                ->each(function (Payment $p) use ($events) {
                    $events->push([
                        'when'   => $p->payment_date ?? $p->created_at,
                        'kind'   => 'payment',
                        'action' => $p->status,
                        'actor'  => '—',
                        'title'  => 'Payment ' . $p->number . ' · ' . ucfirst($p->method) . ' · TZS ' . number_format((float) $p->amount),
                        'body'   => 'For invoice ' . ($p->invoice?->number ?? '—') . ' · status ' . $p->status . ($p->reference ? ' · ref ' . $p->reference : ''),
                        'link'   => route('payments.show', $p),
                    ]);
                });

            Receipt::query()
                ->whereIn('invoice_id', $invoiceIds)
                ->latest('id')->limit($limit)
                ->get()
                ->each(function (Receipt $r) use ($events) {
                    $events->push([
                        'when'   => $r->receipt_date ?? $r->created_at,
                        'kind'   => 'receipt',
                        'action' => $r->status,
                        'actor'  => '—',
                        'title'  => 'Receipt ' . $r->number . ' · TZS ' . number_format((float) $r->amount),
                        'body'   => 'Status ' . $r->status,
                        'link'   => route('receipts.print', $r),
                    ]);
                });
        }

        return $events
            ->sortByDesc(fn ($e) => optional($e['when'])->getTimestamp() ?? 0)
            ->take($limit)
            ->values();
    }

    private function renderChanges($changes): ?string
    {
        if (! is_array($changes) || empty($changes)) return null;
        $parts = [];
        foreach (array_slice($changes, 0, 4, true) as $field => $diff) {
            if (is_array($diff) && array_key_exists('from', $diff)) {
                $from = is_scalar($diff['from']) ? (string) $diff['from'] : json_encode($diff['from']);
                $to   = is_scalar($diff['to'])   ? (string) $diff['to']   : json_encode($diff['to']);
                $parts[] = "{$field}: {$from} → {$to}";
            } elseif (is_scalar($diff)) {
                $parts[] = "{$field}: {$diff}";
            }
        }
        $more = count($changes) > 4 ? ' …+' . (count($changes) - 4) . ' more' : '';
        return implode(' · ', $parts) . $more;
    }
}
