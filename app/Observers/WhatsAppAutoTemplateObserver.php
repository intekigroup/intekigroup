<?php

namespace App\Observers;

use App\Models\Invoice;
use App\Models\PrintingJob;
use App\Models\Receipt;
use App\Services\WhatsAppTemplateService;

/**
 * One observer, three model types — wired in AppServiceProvider.
 * Each handler is best-effort and silently skips when the brand isn't WhatsApp-enabled.
 */
class WhatsAppAutoTemplateObserver
{
    public function __construct(private WhatsAppTemplateService $svc) {}

    public function created(\Illuminate\Database\Eloquent\Model $m): void
    {
        if ($m instanceof Receipt && $m->status !== 'reversed') {
            $this->svc->sendPaymentReceived($m);
        }
    }

    /**
     * Status transitions only — fire when invoice flips into a customer-facing state, or job is ready.
     */
    public function updated(\Illuminate\Database\Eloquent\Model $m): void
    {
        if ($m instanceof Invoice) {
            $orig = (string) ($m->getOriginal('status') ?? '');
            $now  = (string) $m->status;
            if ($orig !== $now && in_array($now, ['issued', 'sent', 'partial', 'paid'], true) && $orig !== 'sent') {
                $this->svc->sendInvoiceIssued($m);
            }
        }
        if ($m instanceof PrintingJob) {
            $orig = (string) ($m->getOriginal('status') ?? '');
            $now  = (string) $m->status;
            if ($orig !== $now && in_array($now, ['ready_for_collection', 'completed', 'delivered'], true)) {
                $this->svc->sendJobReady($m);
            }
        }
    }
}
