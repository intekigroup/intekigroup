@extends('layouts.app')
@section('title', 'Offline')
@section('content')
    <div class="card card-pad max-w-lg mx-auto text-center">
        <div class="w-12 h-12 mx-auto rounded-xl bg-amber-100 text-amber-700 grid place-items-center mb-3">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.86a10 10 0 0 1 14 0"/><path d="M8.5 16.43a5 5 0 0 1 7 0"/><line x1="12" y1="20" x2="12.01" y2="20"/><path d="M2 2l20 20"/></svg>
        </div>
        <h1 class="text-lg mb-1">You are offline</h1>
        <p class="text-sm text-slate-500 mb-4">Inteki Central OS could not reach the server. Drafts you save will sync automatically when your connection returns.</p>
        <button onclick="location.reload()" class="btn-primary">Try again</button>
    </div>
@endsection
