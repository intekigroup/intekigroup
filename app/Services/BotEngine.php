<?php

namespace App\Services;

use App\Models\BotFlow;
use App\Models\BotSession;
use App\Models\BotStep;
use App\Models\Brand;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\PrintingJob;
use App\Models\Setting;
use App\Models\User;
use App\Scopes\BrandScope;
use App\Services\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BotEngine
{
    public function __construct(
        private CommunicationDispatcher $dispatcher,
        private NotificationService $notif,
    ) {}

    /**
     * Main entry: route an inbound CommunicationMessage through the bot.
     * Bot stays silent if disabled, handed off to a human, or no flow matches.
     */
    public function handle(CommunicationMessage $in): void
    {
        if ($in->channel !== 'whatsapp' || $in->direction !== 'in') return;
        if (! (bool) Setting::get('bot', 'enabled', true)) return;

        $brandId = $in->brand_id;
        $phone   = $in->recipient;
        $textIn  = trim((string) $in->body);

        $session = $this->loadOrCreateSession($phone, $brandId);

        // STOP keyword → opt out for this client
        if (preg_match('/^\s*STOP\s*$/i', $textIn)) {
            if ($in->client_id) {
                Setting::put('client_opt_out', 'whatsapp:client:' . $in->client_id, '1');
            }
            $this->reply($in, 'You have been unsubscribed. Reply START anytime to re-enable messages.');
            return;
        }
        if (preg_match('/^\s*START\s*$/i', $textIn) && $in->client_id) {
            Setting::put('client_opt_out', 'whatsapp:client:' . $in->client_id, '0');
        }

        // Don't trample a live agent
        if ($session->isHandedOff()) return;
        if ($this->humanRecentlyReplied($phone, $brandId)) return;

        // Pick or continue a flow
        if (! $session->flow_id || $session->isExpired()) {
            $flow = $this->matchFlow($brandId, $textIn);
            if (! $flow) return;
            $session->flow_id          = $flow->id;
            $session->current_step_key = $flow->start_step_key;
            $session->context          = [];
            $session->expires_at       = now()->addMinutes(30);
            $session->save();
            $this->sendStep($in, $flow, $flow->step($flow->start_step_key));
            return;
        }

        $flow = BotFlow::find($session->flow_id);
        if (! $flow) return;
        $current = $flow->step((string) $session->current_step_key);
        if (! $current) return;

        // Capture answer + decide next
        $context        = (array) $session->context;
        $context[$current->key] = $textIn;
        $session->context       = $context;
        $session->expires_at    = now()->addMinutes(30);

        $nextKey = $this->resolveNext($current, $textIn, $in);
        if (! $nextKey) {
            $session->save();
            return; // wait for valid input
        }

        $next = $flow->step($nextKey);
        if (! $next) {
            // Unknown next → end silently
            $session->flow_id = null; $session->current_step_key = null; $session->save();
            return;
        }

        $session->current_step_key = $next->key;
        $session->save();

        // Action steps don't prompt; they execute and immediately advance to next.default.
        if ($next->type === 'action') {
            $this->executeAction($in, $session, $flow, $next);
            return;
        }

        $this->sendStep($in, $flow, $next);
    }

    /** Look up an existing session or mint a fresh one. */
    private function loadOrCreateSession(string $phone, ?int $brandId): BotSession
    {
        $s = BotSession::where('phone', $phone)
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->latest('id')
            ->first();
        return $s ?: BotSession::create([
            'phone'      => $phone,
            'brand_id'   => $brandId,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /** Active flow whose trigger keywords match (case-insensitive substring); else default flow. */
    private function matchFlow(?int $brandId, string $text): ?BotFlow
    {
        $flows = BotFlow::where('is_active', true)
            ->where(function ($q) use ($brandId) {
                $q->whereNull('brand_id');
                if ($brandId) $q->orWhere('brand_id', $brandId);
            })
            ->orderByRaw('brand_id IS NULL') // brand-specific first
            ->get();

        $textLc = mb_strtolower($text);
        foreach ($flows as $f) {
            foreach ((array) ($f->trigger_keywords ?? []) as $kw) {
                if ($kw && str_contains($textLc, mb_strtolower($kw))) return $f;
            }
        }
        return $flows->firstWhere('is_default', true);
    }

    /** Reply-id mapping wins; otherwise default; otherwise null (= stay on this step). */
    private function resolveNext(BotStep $step, string $reply, CommunicationMessage $in): ?string
    {
        $rules = (array) ($step->next ?? []);

        // Interactive replies carry their id in the saved JSON payload — prefer that for routing.
        $payload = (array) ($in->json_payload ?? []);
        $replyId = $payload['interactive']['button_reply']['id']
                ?? $payload['interactive']['list_reply']['id']
                ?? null;
        if ($replyId && isset($rules[$replyId])) return (string) $rules[$replyId];

        // Text-based mapping (case-insensitive)
        foreach ($rules as $k => $v) {
            if ($k === 'default') continue;
            if (mb_strtolower((string) $k) === mb_strtolower($reply)) return (string) $v;
        }
        return $rules['default'] ?? null;
    }

    /** Materialize the step prompt + options into an outbound CommunicationMessage. */
    private function sendStep(CommunicationMessage $in, BotFlow $flow, ?BotStep $step): void
    {
        if (! $step) return;
        $prompt = $this->renderTemplate((string) $step->prompt, $in);

        if ($step->type === 'buttons' && ! empty($step->options)) {
            $this->reply($in, $prompt, [
                'kind'    => 'buttons',
                'body'    => $prompt,
                'buttons' => $step->options,
            ]);
            return;
        }

        if ($step->type === 'list' && ! empty($step->options)) {
            $this->reply($in, $prompt, [
                'kind'     => 'list',
                'body'     => $prompt,
                'button'   => $step->action_config['button'] ?? 'Choose',
                'sections' => $step->options,
            ]);
            return;
        }

        if ($step->type === 'action') {
            // Should be handled by executeAction; treat as no-op here for safety.
            return;
        }

        $this->reply($in, $prompt);
    }

    /** Run a built-in action and continue to the next step (or end). */
    private function executeAction(CommunicationMessage $in, BotSession $session, BotFlow $flow, BotStep $step): void
    {
        $action = (string) $step->action;
        $cfg    = (array)  ($step->action_config ?? []);
        $context = (array) $session->context;

        switch ($action) {
            case 'lookup_invoice':
                $key = $cfg['from'] ?? 'ask_invoice_no';
                $needle = trim((string) ($context[$key] ?? ''));
                $inv = $needle ? Invoice::withoutGlobalScope(BrandScope::class)
                    ->where(function ($q) use ($needle) {
                        $q->where('number', $needle)
                          ->orWhere('public_token', $needle);
                    })
                    ->first() : null;

                if (! $inv) {
                    $this->reply($in, "Sorry, I couldn't find an invoice matching \"{$needle}\". Reply menu to start over.");
                } else {
                    $bal  = (float) $inv->balance;
                    $verify = route('public.invoice', ['token' => $inv->public_token]);
                    $body = $bal <= 0
                        ? "Invoice {$inv->number} is fully PAID. Total: {$inv->currency} " . number_format((float) $inv->grand_total, 2) . "\n\nView: {$verify}"
                        : "Invoice {$inv->number}\nTotal: {$inv->currency} " . number_format((float) $inv->grand_total, 2)
                          . "\nBalance due: {$inv->currency} " . number_format($bal, 2)
                          . ($inv->due_date ? "\nDue: " . $inv->due_date->format('d M Y') : '')
                          . "\n\nView / pay: {$verify}";
                    $this->reply($in, $body);
                }
                break;

            case 'lookup_job':
                $key = $cfg['from'] ?? 'ask_job_no';
                $needle = trim((string) ($context[$key] ?? ''));
                $job = $needle ? PrintingJob::withoutGlobalScope(BrandScope::class)
                    ->where('number', $needle)->first() : null;
                if (! $job) {
                    $this->reply($in, "I couldn't find job \"{$needle}\". Reply menu to start over.");
                } else {
                    $body = "Job {$job->number}\nStatus: " . ucfirst((string) $job->status)
                        . ($job->deadline ? "\nDeadline: " . $job->deadline->format('d M Y') : '')
                        . ($job->notes ? "\n\n{$job->notes}" : '');
                    $this->reply($in, $body);
                }
                break;

            case 'create_lead':
                $name  = trim((string) ($context[$cfg['name_from']  ?? 'ask_name']  ?? ''));
                $brief = trim((string) ($context[$cfg['brief_from'] ?? 'ask_brief'] ?? ''));
                $lead = Lead::create([
                    'lead_code'        => 'LEAD-' . now()->format('ymd') . '-' . strtoupper(Str::random(4)),
                    'brand_id'         => $in->brand_id,
                    'client_id'        => $in->client_id,
                    'name'             => $name ?: ('WhatsApp: ' . $in->recipient),
                    'phone'            => $in->recipient,
                    'whatsapp'         => $in->recipient,
                    'source'           => 'whatsapp',
                    'priority'         => 'normal',
                    'status'           => 'new',
                    'notes'            => $brief,
                ]);
                $this->reply($in, "Thanks! Our team will reach out shortly. Reference: {$lead->lead_code}.");

                // Notify sales-capable users for the brand.
                $audience = User::permission('lead.edit')
                    ->whereHas('brands', fn ($b) => $in->brand_id ? $b->where('brands.id', $in->brand_id) : $b)
                    ->get();
                foreach ($audience as $u) {
                    $this->notif->push($u, 'comm.inbound', "New WhatsApp lead: {$lead->name}",
                        ($brief ?: 'No brief.'), route('leads.show', $lead), $lead);
                }
                break;

            case 'handoff':
                $session->forceFill([
                    'handed_off'    => true,
                    'handoff_until' => now()->addHours(6),
                ])->save();
                $this->reply($in, "Connecting you to a teammate. We'll respond shortly.");

                $audience = User::permission('lead.edit')
                    ->whereHas('brands', fn ($b) => $in->brand_id ? $b->where('brands.id', $in->brand_id) : $b)
                    ->get();
                foreach ($audience as $u) {
                    $this->notif->push($u, 'comm.inbound',
                        'WhatsApp handoff requested',
                        "Phone {$in->recipient} asked to talk to a person.",
                        null, $in);
                }
                break;

            case 'end':
            default:
                // No-op
                break;
        }

        // Advance to next step if defined.
        $rules = (array) ($step->next ?? []);
        $nextKey = $rules['default'] ?? null;
        if ($nextKey && ($next = $flow->step($nextKey))) {
            $session->current_step_key = $next->key;
            $session->save();
            if ($next->type === 'action') {
                $this->executeAction($in, $session, $flow, $next);
            } else {
                $this->sendStep($in, $flow, $next);
            }
        } else {
            $session->flow_id = null;
            $session->current_step_key = null;
            $session->save();
        }
    }

    /** Build an outbound CommunicationMessage and dispatch it through the existing channel router. */
    private function reply(CommunicationMessage $in, string $body, ?array $interactive = null): void
    {
        $out = CommunicationMessage::create([
            'brand_id'        => $in->brand_id,
            'client_id'       => $in->client_id,
            'related_type'    => CommunicationMessage::class,
            'related_id'      => $in->id,
            'conversation_id' => $in->conversation_id,
            'channel'         => 'whatsapp',
            'direction'       => 'out',
            'recipient'       => $in->recipient,
            'subject'         => 'Bot reply',
            'body'            => $body,
            'message_type'    => 'support',
            'status'          => 'queued',
            'interactive'     => $interactive,
        ]);
        $this->dispatcher->send($out);
    }

    /** {{client.name}}, {{brand.name}}, {{phone}} substitution. */
    private function renderTemplate(string $tmpl, CommunicationMessage $in): string
    {
        $vars = [
            '{{client.name}}' => optional($in->client)->name ?? 'there',
            '{{brand.name}}'  => optional(Brand::find($in->brand_id))->name ?? '',
            '{{phone}}'       => $in->recipient,
        ];
        return strtr($tmpl, $vars);
    }

    /** True if a real user has sent an outbound message in this conversation in the last 30 min. */
    private function humanRecentlyReplied(string $phone, ?int $brandId): bool
    {
        return CommunicationMessage::withoutGlobalScopes()
            ->where('channel', 'whatsapp')
            ->where('direction', 'out')
            ->where('recipient', $phone)
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->whereNotNull('user_id') // bot replies have user_id NULL
            ->where('created_at', '>=', now()->subMinutes(30))
            ->exists();
    }
}
