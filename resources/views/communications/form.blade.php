@extends('layouts.app')

@section('title', 'Log message')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('communications.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">Log a message</h1>
            <p class="text-sm text-slate-500">Record an outbound or inbound communication for the audit trail</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('communications.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="related_type" value="{{ old('related_type', $message->related_type) }}">
        <input type="hidden" name="related_id"   value="{{ old('related_id', $message->related_id) }}">

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Routing</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">Select brand</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $message->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client</label>
                    <select name="client_id" class="select" id="client-select">
                        <option value="">— None —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}"
                                    data-phone="{{ $c->phone }}"
                                    data-whatsapp="{{ $c->whatsapp }}"
                                    data-email="{{ $c->email }}"
                                    @selected(old('client_id', $message->client_id) == $c->id)>{{ $c->name }} — {{ $c->phone }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Channel *</label>
                    <select name="channel" class="select" id="channel-select" required>
                        @foreach ($channels as $key => $label)
                            <option value="{{ $key }}" @selected(old('channel', $message->channel) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Direction *</label>
                    <select name="direction" class="select" required>
                        <option value="out" @selected(old('direction', $message->direction ?? 'out') === 'out')>Outbound</option>
                        <option value="in"  @selected(old('direction', $message->direction) === 'in')>Inbound</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Recipient</label>
                    <input type="text" name="recipient" id="recipient-input" value="{{ old('recipient', $message->recipient) }}" class="input" placeholder="Phone, email or @handle">
                    <p class="text-xs text-slate-500 mt-1" id="recipient-hint">Auto-fills from selected client based on channel.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Message type *</label>
                    <select name="message_type" class="select" required>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(old('message_type', $message->message_type ?? 'operational') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status</label>
                    <select name="status" class="select">
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $message->status ?? 'queued') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Content</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Template</label>
                    <input type="text" name="template" value="{{ old('template', $message->template) }}" class="input" placeholder="e.g. invoice_reminder_v2">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Subject (email)</label>
                    <input type="text" name="subject" value="{{ old('subject', $message->subject) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Body *</label>
                    <textarea name="body" class="input textarea" rows="6" required>{{ old('body', $message->body) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Cost (TZS)</label>
                    <input type="number" step="0.0001" min="0" name="cost" value="{{ old('cost', $message->cost ?? 0) }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Sent at</label>
                    <input type="datetime-local" name="sent_at" value="{{ old('sent_at', optional($message->sent_at)->format('Y-m-d\TH:i')) }}" class="input">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('communications.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save message</button>
        </div>
    </form>

    <script>
        (function () {
            const clientSel  = document.getElementById('client-select');
            const channelSel = document.getElementById('channel-select');
            const recipient  = document.getElementById('recipient-input');
            const hint       = document.getElementById('recipient-hint');

            function autofill() {
                const opt = clientSel.options[clientSel.selectedIndex];
                if (!opt || !opt.value) return;
                const ch = channelSel.value;
                let v = '';
                if (ch === 'whatsapp') v = opt.dataset.whatsapp || opt.dataset.phone || '';
                else if (ch === 'sms' || ch === 'call') v = opt.dataset.phone || '';
                else if (ch === 'email') v = opt.dataset.email || '';
                if (v && (!recipient.value || recipient.dataset.auto === '1')) {
                    recipient.value = v;
                    recipient.dataset.auto = '1';
                    hint.textContent = 'Auto-filled from client (' + ch + ').';
                }
            }
            recipient.addEventListener('input', () => recipient.dataset.auto = '');
            clientSel.addEventListener('change', autofill);
            channelSel.addEventListener('change', autofill);
        })();
    </script>
@endsection
