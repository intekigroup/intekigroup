@extends('layouts.app')

@section('title', $supplier->exists ? 'Edit supplier' : 'New supplier')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('suppliers.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $supplier->exists ? 'Edit supplier' : 'New supplier' }}</h1>
            <p class="text-sm text-slate-500">{{ $supplier->exists ? $supplier->name : 'Add a vendor for procurement and expenses' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
          class="space-y-5">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Profile</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $supplier->name) }}" class="input" required autofocus>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="input" placeholder="+255 …">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Address</label>
                    <textarea name="address" class="input textarea" rows="2">{{ old('address', $supplier->address) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Notes</label>
                    <textarea name="notes" class="input textarea" rows="3" placeholder="Payment terms, products supplied, contacts…">{{ old('notes', $supplier->notes) }}</textarea>
                </div>
                <div class="flex items-center pt-2 sm:col-span-2">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active ?? true))>
                        <span class="text-sm text-slate-700">Active (selectable on new expenses / POs)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('suppliers.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $supplier->exists ? 'Save changes' : 'Create supplier' }}</button>
        </div>
    </form>
@endsection
