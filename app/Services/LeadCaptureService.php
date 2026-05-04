<?php

namespace App\Services;

use App\Models\CommunicationMessage;
use App\Models\Lead;
use App\Models\User;
use App\Scopes\BrandScope;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Turns brand-new inbound WhatsApp/SMS messages from unknown phones into Lead rows
 * so sales sees them in the CRM without manual triage.
 *
 * Idempotent: same phone never produces a second Lead — subsequent inbound just attaches
 * the message to the existing Lead via related_type/related_id.
 */
class LeadCaptureService
{
    public function __construct(private NotificationService $notif) {}

    /**
     * Returns the Lead (newly created or existing) the inbound message belongs to,
     * or null if the message is from a known Client (no Lead needed).
     */
    public function captureFromInbound(CommunicationMessage $msg): ?Lead
    {
        if ($msg->direction !== 'in') return null;
        if ($msg->client_id) return null;            // we already know who they are
        $phone = (string) $msg->recipient;
        if ($phone === '') return null;

        // Match against indexed phone_normalized (last 9 digits of phone or whatsapp).
        $tail = \App\Models\Client::normalizePhone($phone);
        if (! $tail) return null;

        $existing = Lead::withoutGlobalScopes()
            ->where('phone_normalized', $tail)
            ->first(['id', 'phone', 'whatsapp', 'brand_id']);

        if ($existing) {
            // Re-link the inbound to this lead for activity stream context.
            $msg->forceFill(['related_type' => Lead::class, 'related_id' => $existing->id])->save();
            return $existing;
        }

        try {
            $lead = Lead::create([
                'lead_code'  => 'LEAD-' . now()->format('ymd') . '-' . strtoupper(Str::random(4)),
                'brand_id'   => $msg->brand_id,
                'name'       => $this->guessName($msg, $phone),
                'phone'      => $phone,
                'whatsapp'   => $phone,
                'source'     => $msg->channel === 'whatsapp' ? 'whatsapp' : 'sms',
                'priority'   => 'normal',
                'status'     => 'new',
                'notes'      => "Auto-captured from inbound {$msg->channel} on " . now()->format('d M Y H:i') . ".\n\nFirst message:\n" . $msg->body,
            ]);
            $msg->forceFill(['related_type' => Lead::class, 'related_id' => $lead->id])->save();
            $this->notifySales($lead, $msg);
            return $lead;
        } catch (\Throwable $e) {
            Log::warning('lead.capture.failed', ['phone' => $phone, 'msg_id' => $msg->id, 'err' => $e->getMessage()]);
            return null;
        }
    }

    private function guessName(CommunicationMessage $msg, string $phone): string
    {
        // Use WA contact profile name if we recorded it
        $payload = (array) ($msg->json_payload ?? []);
        $contactName = $payload['_contact_name'] ?? null;
        if ($contactName) return (string) $contactName;

        // Fallback: the subject often holds "Inbound from {Name}"
        if (preg_match('/Inbound from (.+)$/u', (string) $msg->subject, $m)) {
            return trim($m[1]);
        }
        return 'WhatsApp ' . substr($phone, -4);
    }

    private function notifySales(Lead $lead, CommunicationMessage $msg): void
    {
        $audience = User::permission('lead.edit')
            ->whereHas('brands', fn ($b) => $msg->brand_id ? $b->where('brands.id', $msg->brand_id) : $b)
            ->get();

        foreach ($audience as $u) {
            $this->notif->push(
                $u, 'comm.inbound',
                "New WhatsApp lead: {$lead->name}",
                Str::limit($msg->body, 140),
                route('leads.show', $lead),
                $lead,
            );
        }
    }
}
