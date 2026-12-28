@extends('layouts.app')
@section('title', 'WhatsApp Alerts — ZamSmart Payroll')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">← Settings</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">WhatsApp Alerts</h1>
        <p class="text-sm text-slate-500 mt-0.5">Choose which automated WhatsApp notifications your organisation sends via WaAPI.</p>
    </div>

    @if (! $configured)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            WhatsApp (WaAPI) is not currently active on the platform. Your preferences are saved and will apply automatically once enabled.
        </div>
    @endif

    <form method="POST" action="{{ route('settings.whatsapp.update') }}" class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
        @csrf
        @method('PUT')

        @foreach($toggles as $key => $meta)
            <label class="p-5 flex items-start justify-between gap-4 cursor-pointer hover:bg-slate-50/50">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $meta['label'] }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $meta['description'] }}</p>
                </div>
                <input type="checkbox" name="settings[{{ $key }}]" value="1"
                       @checked($company?->whatsappAlertEnabled($key))
                       class="mt-1 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 shrink-0">
            </label>
        @endforeach

        <div class="p-4 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
                Save Preferences
            </button>
        </div>
    </form>
</div>
@endsection
