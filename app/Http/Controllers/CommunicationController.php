<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommunicationRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Services\CommunicationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public const CHANNELS = [
        'whatsapp' => 'WhatsApp',
        'sms'      => 'SMS',
        'email'    => 'Email',
        'call'     => 'Phone call',
        'internal' => 'Internal note',
    ];

    public const TYPES = [
        'marketing'    => 'Marketing',
        'sales'        => 'Sales',
        'operational'  => 'Operational',
        'reminder'     => 'Reminder',
        'support'      => 'Support',
        'internal'     => 'Internal',
        'announcement' => 'Announcement',
    ];

    public const STATUSES = [
        'queued'    => 'Queued',
        'sent'      => 'Sent',
        'delivered' => 'Delivered',
        'read'      => 'Read',
        'failed'    => 'Failed',
        'replied'   => 'Replied',
    ];

    public function index(Request $request): View
    {
        $q         = trim((string) $request->query('q', ''));
        $channel   = $request->query('channel');
        $direction = $request->query('direction');
        $status    = $request->query('status');
        $brandId   = $request->query('brand_id');

        $messages = CommunicationMessage::query()
            ->with(['brand:id,name,color', 'client:id,name', 'user:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('recipient', 'like', "%{$q}%")
                  ->orWhere('subject', 'like', "%{$q}%")
                  ->orWhere('body', 'like', "%{$q}%")
                  ->orWhere('template', 'like', "%{$q}%");
            }))
            ->when($channel,   fn ($qb, $c) => $qb->where('channel', $c))
            ->when($direction, fn ($qb, $d) => $qb->where('direction', $d))
            ->when($status,    fn ($qb, $s) => $qb->where('status', $s))
            ->when($brandId,   fn ($qb, $b) => $qb->where('brand_id', $b))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $kpis = [
            'total'     => CommunicationMessage::count(),
            'sent'      => CommunicationMessage::whereIn('status', ['sent','delivered','read'])->count(),
            'failed'    => CommunicationMessage::where('status', 'failed')->count(),
            'whatsapp'  => CommunicationMessage::where('channel', 'whatsapp')->count(),
            'sms'       => CommunicationMessage::where('channel', 'sms')->count(),
            'cost_sum'  => (float) CommunicationMessage::sum('cost'),
        ];

        return view('communications.index', [
            'messages'  => $messages,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'channels'  => self::CHANNELS,
            'statuses'  => self::STATUSES,
            'kpis'      => $kpis,
            'filters'   => compact('q', 'channel', 'direction', 'status', 'brandId'),
        ]);
    }

    public function create(Request $request): View
    {
        $message = new CommunicationMessage([
            'brand_id'     => $request->query('brand_id') ?: $request->user()?->default_brand_id,
            'channel'      => $request->query('channel', 'whatsapp'),
            'direction'    => 'out',
            'message_type' => 'operational',
            'status'       => 'queued',
            'related_type' => $request->query('related_type'),
            'related_id'   => $request->query('related_id'),
            'recipient'    => $request->query('recipient'),
            'body'         => $request->query('body'),
        ]);

        if ($cid = $request->query('client_id')) {
            $client = Client::find($cid);
            if ($client) {
                $message->client_id = $client->id;
                if (! $message->recipient) {
                    $message->recipient = $client->whatsapp ?: $client->phone;
                }
            }
        }

        return view('communications.form', [
            'message'  => $message,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone','whatsapp','email']),
            'channels' => self::CHANNELS,
            'types'    => self::TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(CommunicationRequest $request, CommunicationDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        if (in_array(($data['status'] ?? 'queued'), ['sent','delivered','read']) && empty($data['sent_at'])) {
            $data['sent_at'] = now();
        }

        $msg = CommunicationMessage::create($data);

        // Outbound queued messages auto-dispatch through the channel handler.
        $flashKey = 'success';
        $flashMsg = 'Message logged.';
        if ($msg->direction === 'out' && $msg->status === 'queued') {
            $sent = $dispatcher->send($msg);
            $msg->refresh();
            if ($sent) {
                $flashMsg = "Message sent ({$msg->channel}).";
            } else {
                $flashKey = 'error';
                $flashMsg = "Message logged but send failed: " . ($msg->error_reason ?? 'unknown');
            }
        }

        return redirect()
            ->route('communications.show', $msg)
            ->with($flashKey, $flashMsg);
    }

    public function send(CommunicationMessage $communication, CommunicationDispatcher $dispatcher): RedirectResponse
    {
        if ($communication->direction !== 'out') {
            return back()->with('error', 'Only outbound messages can be sent.');
        }
        if (! in_array($communication->status, ['queued','failed'], true)) {
            return back()->with('error', "Cannot send a message in status \"{$communication->status}\".");
        }

        $sent = $dispatcher->send($communication);

        return back()->with(
            $sent ? 'success' : 'error',
            $sent ? "Sent ({$communication->channel})." : 'Send failed: ' . ($communication->fresh()->error_reason ?? 'unknown')
        );
    }

    public function show(CommunicationMessage $communication): View
    {
        $communication->load(['brand:id,name,color', 'client:id,name,phone', 'user:id,name']);

        return view('communications.show', [
            'message'  => $communication,
            'channels' => self::CHANNELS,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function markStatus(Request $request, CommunicationMessage $communication): RedirectResponse
    {
        $data = $request->validate([
            'status'       => ['required', 'in:sent,delivered,read,failed,replied'],
            'error_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $patch = ['status' => $data['status']];

        if (in_array($data['status'], ['sent','delivered','read']) && ! $communication->sent_at) {
            $patch['sent_at'] = now();
        }
        if ($data['status'] === 'failed') {
            $patch['error_reason'] = $data['error_reason'] ?? 'Marked failed manually';
        }

        $communication->update($patch);

        return back()->with('success', "Status updated to {$data['status']}.");
    }

    public function destroy(CommunicationMessage $communication): RedirectResponse
    {
        $communication->delete();

        return redirect()
            ->route('communications.index')
            ->with('success', 'Message removed from log.');
    }
}
