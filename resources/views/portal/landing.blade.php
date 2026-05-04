@extends('portal.layout')
@section('title', 'Client portal')

@section('content')
    <div class="card card-pad text-center max-w-md mx-auto mt-10">
        <h1 class="text-xl font-semibold mb-2">Client portal</h1>
        <p class="text-sm text-slate-600 mb-4">
            This portal is access-by-link only. To view your invoices and receipts, please open the magic-link sent to you by your account manager.
        </p>
        <p class="text-xs text-slate-500">If your link has expired, contact your account manager for a fresh one.</p>
    </div>
@endsection
