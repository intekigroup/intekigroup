@php
    /**
     * Inline action shortcuts. Pass:
     *   $inlineSubject       — the model (Client, Invoice, Task, …)
     *   $inlineTitle         — short label e.g. "invoice IDS-INV-001" (optional)
     *   $inlineBrandId       — brand FK to prefill (optional)
     *   $inlineClientId      — client FK to prefill (optional)
     *   $inlineRecipient     — phone/email to prefill (optional)
     *   $inlineDefaultBody   — pre-filled message body (optional)
     */
    $title       = $inlineTitle       ?? null;
    $brandId     = $inlineBrandId     ?? null;
    $clientId    = $inlineClientId    ?? null;
    $recipient   = $inlineRecipient   ?? null;
    $defaultBody = $inlineDefaultBody ?? null;

    $relatedType = $inlineSubject ? $inlineSubject::class : null;
    $relatedId   = $inlineSubject->id ?? null;

    $commsQs = http_build_query(array_filter([
        'related_type' => $relatedType,
        'related_id'   => $relatedId,
        'brand_id'     => $brandId,
        'client_id'    => $clientId,
        'recipient'    => $recipient,
        'body'         => $defaultBody,
    ], fn ($v) => $v !== null && $v !== ''));

    $taskQs = http_build_query(array_filter([
        'related_type' => $relatedType,
        'related_id'   => $relatedId,
        'brand_id'     => $brandId,
        'client_id'    => $clientId,
        'title'        => $title ? 'Follow up on ' . $title : null,
    ], fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="card card-pad space-y-2">
    <h2 class="text-base font-semibold">Quick actions</h2>
    <div class="flex flex-col sm:flex-row gap-2">
        @can('communication.create')
            <a href="{{ route('communications.create') }}?{{ $commsQs }}" class="btn-secondary flex-1 text-center">
                Log communication
            </a>
        @endcan
        @can('task.create')
            <a href="{{ route('tasks.create') }}?{{ $taskQs }}" class="btn-secondary flex-1 text-center">
                Create follow-up task
            </a>
        @endcan
    </div>
</div>
