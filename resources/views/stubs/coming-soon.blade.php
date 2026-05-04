@extends('layouts.app')

@section('title', ucfirst($module))

@section('content')
    <div class="max-w-2xl mx-auto py-10">
        <div class="card card-pad text-center space-y-3">
            <div class="w-14 h-14 rounded-2xl bg-inteki-50 text-inteki-700 mx-auto grid place-items-center">
                <x-icon name="cog" class="w-7 h-7"/>
            </div>
            <h1 class="text-xl">{{ ucfirst(str_replace('_', ' ', $module)) }}</h1>
            <p class="text-sm text-slate-600">
                This module is part of the Inteki Central OS roadmap. The data model is in place;
                the UI for <span class="font-medium">{{ $module }}</span> is being built.
            </p>
            <p class="text-xs text-slate-500">Use the sidebar to navigate to a ready module like <a href="{{ route('clients.index') }}" class="text-inteki-700 hover:underline">Clients</a>.</p>
        </div>
    </div>
@endsection
