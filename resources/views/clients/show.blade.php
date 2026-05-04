@extends('layouts.app')

@section('title', $client->name)

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('clients.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $client->name }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $client->client_code }}</span>
                    · <span>{{ ucfirst($client->client_type) }}</span>
                    @if ($client->region) · {{ $client->region }} @endif
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('clients.edit', $client) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('clients.destroy', $client) }}"
                  onsubmit="return confirm('Archive this client? Linked invoices/quotations are kept.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Profile</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Phone</dt><dd class="text-slate-800">{{ $client->phone }}</dd></div>
                <div><dt class="text-slate-500">WhatsApp</dt><dd class="text-slate-800">{{ $client->whatsapp ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="text-slate-800">{{ $client->email ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Source</dt><dd class="text-slate-800">{{ $client->source ? ucfirst($client->source) : '—' }}</dd></div>
                <div><dt class="text-slate-500">Company</dt><dd class="text-slate-800">{{ $client->company_name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Account manager</dt><dd class="text-slate-800">{{ $client->assignedUser?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">TIN</dt><dd class="text-slate-800 font-mono text-xs">{{ $client->tin ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">VRN</dt><dd class="text-slate-800 font-mono text-xs">{{ $client->vrn ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="text-slate-800">{{ $client->address ?? '—' }}</dd></div>
                @if ($client->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="text-slate-800 whitespace-pre-wrap">{{ $client->notes }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="space-y-4">
            @include('partials.inline-actions', [
                'inlineSubject'   => $client,
                'inlineTitle'     => $client->name,
                'inlineBrandId'   => $client->brands->first()?->id,
                'inlineClientId'  => $client->id,
                'inlineRecipient' => $client->whatsapp ?: $client->phone,
            ])

            @can('client.send')
                <div class="card card-pad space-y-2">
                    <h2 class="text-base font-semibold">Client portal</h2>
                    <p class="text-xs text-slate-500">Generate a 30-day magic link so the client can view invoices + receipts. Sent via WhatsApp/SMS if opted-in, otherwise shown for manual share.</p>
                    <form method="POST" action="{{ route('clients.sendPortalLink', $client) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full">Send portal link</button>
                    </form>
                </div>
            @endcan

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Brands</h2>
                @if ($client->brands->count())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($client->brands as $b)
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                                {{ $b->name }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-500">No brands linked.</p>
                @endif
            </div>

            @include('partials.activity-stream', ['streamSubject' => $client])

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Communication preferences</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>WhatsApp marketing: <span class="font-medium">{{ $client->allow_whatsapp_marketing ? 'Allowed' : 'Off' }}</span></li>
                    <li>SMS marketing: <span class="font-medium">{{ $client->allow_sms_marketing ? 'Allowed' : 'Off' }}</span></li>
                    <li>Email marketing: <span class="font-medium">{{ $client->allow_email_marketing ? 'Allowed' : 'Off' }}</span></li>
                    @if ($client->do_not_contact)
                        <li class="text-red-700 font-medium">Do not contact</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
        <div class="kpi">
            <span class="kpi-label">Invoices</span>
            <span class="kpi-value">{{ $client->invoices->count() }}</span>
            <span class="text-xs text-slate-500">TZS {{ number_format($client->invoices->sum('grand_total')) }} total</span>
        </div>
        <div class="kpi">
            <span class="kpi-label">Quotations</span>
            <span class="kpi-value">{{ $client->quotations->count() }}</span>
            <span class="text-xs text-slate-500">{{ $client->quotations->where('status','approved')->count() }} approved</span>
        </div>
        <div class="kpi">
            <span class="kpi-label">Open leads</span>
            <span class="kpi-value">{{ $client->leads->whereNotIn('status', ['won','lost'])->count() }}</span>
            <span class="text-xs text-slate-500">{{ $client->leads->count() }} all-time</span>
        </div>
    </div>
@endsection
