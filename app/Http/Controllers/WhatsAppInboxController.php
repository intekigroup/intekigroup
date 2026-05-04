<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\BotSession;
use App\Models\Brand;
use App\Models\CommunicationMessage;
use App\Services\CommunicationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WhatsAppInboxController extends Controller
{
    public function index(Request $request, ?string $conversationId = null): View
    {
        $brandId = $request->query('brand_id');
        $filter  = $request->query('filter', 'open');   // open | all | unread | mine | bot_off

        // Build conversation list: latest message per conversation_id, with counts.
        $convs = CommunicationMessage::query()
            ->where('channel', 'whatsapp')
            ->whereNotNull('conversation_id')
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->select('conversation_id',
                DB::raw('MAX(id) as last_id'),
                DB::raw('MAX(created_at) as last_at'),
                DB::raw('COUNT(*) as msg_count'),
                DB::raw("SUM(CASE WHEN direction='in' THEN 1 ELSE 0 END) as inbound_count"))
            ->groupBy('conversation_id')
            ->orderByDesc('last_at')
            ->limit(80)
            ->get();

        $lastIds = $convs->pluck('last_id')->all();
        $lastMessages = CommunicationMessage::query()
            ->whereIn('id', $lastIds)
            ->with(['client:id,name', 'brand:id,name,color'])
            ->get()
            ->keyBy('id');

        $phones = $lastMessages->pluck('recipient')->unique()->values();
        $sessions = BotSession::whereIn('phone', $phones)
            ->orderByDesc('id')
            ->get()
            ->groupBy('phone')
            ->map(fn ($g) => $g->first());

        $rows = $convs->map(function ($c) use ($lastMessages, $sessions) {
            $last = $lastMessages->get($c->last_id);
            if (! $last) return null;
            $session = $sessions->get($last->recipient);
            $unread  = $last->direction === 'in' && ! ($last->read_at ?? null);

            return (object) [
                'conversation_id' => $c->conversation_id,
                'last'            => $last,
                'msg_count'       => (int) $c->msg_count,
                'inbound_count'   => (int) $c->inbound_count,
                'session'         => $session,
                'is_handed_off'   => $session && $session->isHandedOff(),
                'unread'          => $unread,
                'phone'           => $last->recipient,
                'client_name'     => $last->client?->name ?? $last->recipient,
                'brand_name'      => $last->brand?->name ?? '—',
                'brand_color'     => $last->brand?->color ?? '#475569',
            ];
        })->filter();

        // Filter rows
        $rows = (match ($filter) {
            'unread'  => $rows->filter(fn ($r) => $r->last->direction === 'in'),
            'bot_off' => $rows->filter(fn ($r) => $r->is_handed_off),
            default   => $rows,
        })->values();

        // Detail view: pick conversation if passed
        $thread = null;
        $activeConv = null;
        if ($conversationId) {
            $activeConv = $rows->firstWhere('conversation_id', $conversationId);
            // If not in current page slice, still load
            if (! $activeConv) {
                $sample = CommunicationMessage::where('conversation_id', $conversationId)->first();
                if ($sample) {
                    $session = BotSession::where('phone', $sample->recipient)->latest('id')->first();
                    $activeConv = (object) [
                        'conversation_id' => $conversationId,
                        'phone'           => $sample->recipient,
                        'client_name'     => $sample->client?->name ?? $sample->recipient,
                        'brand_name'      => $sample->brand?->name ?? '—',
                        'brand_color'     => $sample->brand?->color ?? '#475569',
                        'session'         => $session,
                        'is_handed_off'   => $session && $session->isHandedOff(),
                    ];
                }
            }
            $thread = CommunicationMessage::query()
                ->where('conversation_id', $conversationId)
                ->with(['client:id,name', 'user:id,name'])
                ->orderBy('id')
                ->get();

            // Attachments per message id
            $attachments = Attachment::where('attachable_type', CommunicationMessage::class)
                ->whereIn('attachable_id', $thread->pluck('id'))
                ->get()
                ->groupBy('attachable_id');
            $thread->each(fn ($m) => $m->setRelation('attachments', $attachments->get($m->id) ?? collect()));

            // Mark inbound as read
            CommunicationMessage::where('conversation_id', $conversationId)
                ->where('direction', 'in')
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return view('inbox.whatsapp', [
            'rows'            => $rows,
            'thread'          => $thread,
            'activeConv'      => $activeConv,
            'brands'          => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filter'          => $filter,
            'brandId'         => $brandId,
        ]);
    }

    public function reply(Request $request, string $conversationId, CommunicationDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);

        $sample = CommunicationMessage::where('conversation_id', $conversationId)->first();
        if (! $sample) abort(404);

        $msg = CommunicationMessage::create([
            'brand_id'        => $sample->brand_id,
            'client_id'       => $sample->client_id,
            'user_id'         => $request->user()->id,        // authored by a real human → bot won't trample
            'related_type'    => CommunicationMessage::class,
            'related_id'      => $sample->id,
            'conversation_id' => $conversationId,
            'channel'         => 'whatsapp',
            'direction'       => 'out',
            'recipient'       => $sample->recipient,
            'subject'         => 'Manual reply',
            'body'            => $data['body'],
            'message_type'    => 'support',
            'status'          => 'queued',
        ]);
        $dispatcher->send($msg);

        return back()->with('success', 'Reply sent.');
    }

    public function toggleBot(Request $request, string $conversationId): RedirectResponse
    {
        $sample = CommunicationMessage::where('conversation_id', $conversationId)->first();
        if (! $sample) abort(404);

        $session = BotSession::where('phone', $sample->recipient)
            ->when($sample->brand_id, fn ($q) => $q->where('brand_id', $sample->brand_id))
            ->latest('id')->first();

        if (! $session) {
            $session = BotSession::create([
                'phone'         => $sample->recipient,
                'brand_id'      => $sample->brand_id,
                'expires_at'    => now()->addMinutes(30),
                'handed_off'    => true,
                'handoff_until' => now()->addHours(6),
            ]);
            return back()->with('success', 'Bot paused for 6 hours on this conversation.');
        }

        if ($session->isHandedOff()) {
            $session->forceFill(['handed_off' => false, 'handoff_until' => null])->save();
            return back()->with('success', 'Bot re-enabled.');
        }

        $session->forceFill(['handed_off' => true, 'handoff_until' => now()->addHours(6)])->save();
        return back()->with('success', 'Bot paused for 6 hours.');
    }
}
