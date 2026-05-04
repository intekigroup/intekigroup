<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Quotation;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['groups' => []]);
        }

        $user = $request->user();
        $like = '%' . $q . '%';
        $groups = [];

        // Clients — gated by client.view
        if ($user?->can('client.view')) {
            $clients = Client::query()
                ->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('client_code', 'like', $like))
                ->orderBy('name')
                ->limit(5)
                ->get(['id','name','phone','client_code']);
            if ($clients->isNotEmpty()) {
                $groups[] = ['kind' => 'Clients', 'items' => $clients->map(fn ($c) => [
                    'label'    => $c->name,
                    'sublabel' => trim(($c->client_code ? $c->client_code . ' · ' : '') . ($c->phone ?? '')),
                    'url'      => route('clients.show', $c),
                ])->all()];
            }
        }

        // Invoices — gated by invoice.view
        if ($user?->can('invoice.view')) {
            $invoices = Invoice::query()
                ->where(fn ($w) => $w->where('number', 'like', $like)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)))
                ->with('client:id,name')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id','number','client_id','grand_total','status']);
            if ($invoices->isNotEmpty()) {
                $groups[] = ['kind' => 'Invoices', 'items' => $invoices->map(fn ($i) => [
                    'label'    => $i->number,
                    'sublabel' => ($i->client?->name ?? '—') . ' · ' . ucfirst($i->status) . ' · TZS ' . number_format((float) $i->grand_total),
                    'url'      => route('invoices.show', $i),
                ])->all()];
            }
        }

        // Leads — gated by lead.view
        if ($user?->can('lead.view')) {
            $leads = Lead::query()
                ->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('lead_code', 'like', $like)
                    ->orWhere('phone', 'like', $like))
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id','name','lead_code','status']);
            if ($leads->isNotEmpty()) {
                $groups[] = ['kind' => 'Leads', 'items' => $leads->map(fn ($l) => [
                    'label'    => $l->name,
                    'sublabel' => ($l->lead_code ?? '—') . ' · ' . ucfirst($l->status),
                    'url'      => route('leads.show', $l),
                ])->all()];
            }
        }

        // Quotations — gated by quotation.view
        if ($user?->can('quotation.view')) {
            $quotations = Quotation::query()
                ->where(fn ($w) => $w->where('number', 'like', $like)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)))
                ->with('client:id,name')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id','number','client_id','grand_total','status']);
            if ($quotations->isNotEmpty()) {
                $groups[] = ['kind' => 'Quotations', 'items' => $quotations->map(fn ($q) => [
                    'label'    => $q->number,
                    'sublabel' => ($q->client?->name ?? '—') . ' · ' . ucfirst($q->status) . ' · TZS ' . number_format((float) $q->grand_total),
                    'url'      => route('quotations.show', $q),
                ])->all()];
            }
        }

        // Tasks — gated by task.view
        if ($user?->can('task.view')) {
            $tasks = Task::query()
                ->where('title', 'like', $like)
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id','title','status','priority']);
            if ($tasks->isNotEmpty()) {
                $groups[] = ['kind' => 'Tasks', 'items' => $tasks->map(fn ($t) => [
                    'label'    => $t->title,
                    'sublabel' => ucfirst($t->status) . ' · ' . ucfirst($t->priority),
                    'url'      => route('tasks.show', $t),
                ])->all()];
            }
        }

        return response()->json(['groups' => $groups]);
    }
}
