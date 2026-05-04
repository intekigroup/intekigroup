<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $type    = $request->query('type');

        $clients = Client::query()
            ->with(['brands:id,name,color', 'assignedUser:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('company_name', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('client_code', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->whereHas('brands', fn ($b) => $b->where('brands.id', $bid)))
            ->when($type, fn ($qb, $t) => $qb->where('client_type', $t))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('clients.index', [
            'clients' => $clients,
            'brands'  => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters' => compact('q', 'brandId', 'type'),
        ]);
    }

    public function create(): View
    {
        return view('clients.form', [
            'client'        => new Client(['client_type' => 'individual']),
            'brands'        => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'users'         => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'selectedBrand' => [],
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $brandIds = $data['brand_ids'];
        unset($data['brand_ids']);

        $data['client_code'] = $this->nextClientCode();

        $client = Client::create($data);
        $client->brands()->sync($brandIds);

        return redirect()
            ->route('clients.show', $client)
            ->with('success', "Client {$client->name} created.");
    }

    public function show(Client $client): View
    {
        $client->load(['brands:id,name,color', 'assignedUser:id,name', 'invoices', 'quotations', 'leads']);
        return view('clients.show', compact('client'));
    }

    public function edit(Client $client): View
    {
        return view('clients.form', [
            'client'        => $client,
            'brands'        => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'users'         => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'selectedBrand' => $client->brands()->pluck('brands.id')->all(),
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();
        $brandIds = $data['brand_ids'];
        unset($data['brand_ids']);

        $client->update($data);
        $client->brands()->sync($brandIds);

        return redirect()
            ->route('clients.show', $client)
            ->with('success', "Client {$client->name} updated.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        $name = $client->name;
        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', "Client {$name} archived.");
    }

    public function sendPortalLink(Client $client, \App\Services\ClientPortalService $portal, \App\Services\CommunicationDispatcher $dispatcher): RedirectResponse
    {
        if ($client->do_not_contact) {
            return back()->with('error', 'Client is marked do-not-contact — link not sent.');
        }
        $tk  = $portal->issueToken($client, request()->user()?->id, $this->preferredChannel($client));
        $url = $portal->urlFor($tk);
        $brand = $client->brands->first();

        // Pick channel based on opt-ins; if neither, just flash the URL for the staffer to copy.
        $channel = null; $recipient = null;
        if ($client->allow_whatsapp_marketing && ($r = $client->whatsapp ?: $client->phone)) {
            $channel = 'whatsapp'; $recipient = $r;
        } elseif ($client->allow_sms_marketing && $client->phone) {
            $channel = 'sms'; $recipient = $client->phone;
        }

        if (! $channel) {
            return back()->with('success', "Portal link generated (no opt-in channel — copy and share manually): {$url}");
        }

        $body = "Hi " . $client->name . ", here is your secure link to view invoices and receipts from "
              . ($brand?->name ?? config('app.name')) . ":\n\n" . $url
              . "\n\nLink expires in 30 days.";

        $msg = \App\Models\CommunicationMessage::create([
            'brand_id'     => $brand?->id ?? \App\Models\Brand::where('is_active', true)->orderBy('sort_order')->value('id'),
            'client_id'    => $client->id,
            'related_type' => Client::class,
            'related_id'   => $client->id,
            'channel'      => $channel,
            'direction'    => 'out',
            'recipient'    => $recipient,
            'message_type' => 'operational',
            'subject'      => 'Client portal access',
            'body'         => $body,
            'status'       => 'queued',
            'template'     => 'portal_link:' . $tk->id,
        ]);
        $dispatcher->send($msg);
        $msg->refresh();

        return back()->with(
            $msg->status === 'sent' ? 'success' : 'error',
            $msg->status === 'sent'
                ? "Portal link sent via {$channel} to {$recipient}."
                : "Token created but send failed: " . ($msg->error_reason ?? 'unknown') . " · share manually: {$url}"
        );
    }

    private function preferredChannel(Client $c): ?string
    {
        if ($c->allow_whatsapp_marketing) return 'whatsapp';
        if ($c->allow_sms_marketing)      return 'sms';
        return 'manual';
    }

    private function nextClientCode(): string
    {
        $next = (int) (Client::withTrashed()->max('id') ?? 0) + 1;
        return 'CL-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
