@extends('layouts.app')

@section('title', 'Packages')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('invitepro.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">InvitePro packages</h1>
                <p class="text-sm text-slate-500">{{ $packages->total() }} total · pricing & inclusions</p>
            </div>
        </div>
        <a href="{{ route('invitepro.packages.create') }}" class="btn-primary">+ New package</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse ($packages as $p)
            <div class="card card-pad space-y-3 {{ $p->is_active ? '' : 'opacity-60' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold">{{ $p->name }}</h2>
                        <div class="text-xs text-slate-500">{{ $p->guest_limit }} guests included</div>
                    </div>
                    @if ($p->is_active) <span class="badge-paid">Active</span> @else <span class="badge-draft">Inactive</span> @endif
                </div>

                @if ($p->description)
                    <p class="text-sm text-slate-600">{{ $p->description }}</p>
                @endif

                <div class="text-2xl font-semibold tabular-nums">TZS {{ number_format($p->price) }}</div>
                <div class="text-xs text-slate-500">+ TZS {{ number_format($p->extra_guest_price) }} per extra guest</div>

                <ul class="text-sm text-slate-700 space-y-1 pt-2 border-t border-surface-border">
                    <li>📱 {{ $p->whatsapp_included }} WhatsApp messages</li>
                    <li>✉️ {{ $p->sms_included }} SMS messages</li>
                    @if ($p->card_design_included) <li>🎨 Card design included</li> @endif
                    @if ($p->qr_scanning) <li>📷 QR scanning</li> @endif
                    @if ($p->phone_followup) <li>📞 Phone follow-up</li> @endif
                    @if ($p->map_sharing) <li>📍 Map sharing</li> @endif
                </ul>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-surface-border">
                    <a href="{{ route('invitepro.packages.edit', $p) }}" class="btn-secondary !h-8 !px-3 text-xs">Edit</a>
                    <form method="POST" action="{{ route('invitepro.packages.destroy', $p) }}" onsubmit="return confirm('Delete package {{ $p->name }}?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger !h-8 !px-3 text-xs">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm sm:col-span-2 xl:col-span-3">No packages yet — create the first one.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $packages->links() }}</div>
@endsection
