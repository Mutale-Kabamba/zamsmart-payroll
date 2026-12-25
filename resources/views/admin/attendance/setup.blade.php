@extends('layouts.app')
@section('title', 'Sites & shifts — ZamSmart Payroll')

@section('content')
@include('admin.attendance._tabs', ['heading' => 'Sites & shifts', 'intro' => 'Where people work and the shift times you roster. Clock-ins away from every site are kept but flagged for you.'])

<div class="grid gap-6 lg:grid-cols-2">
    <section class="bg-white rounded-xl border border-slate-200 p-5" x-data="{ locating: false, lat: '{{ old('latitude') }}', lng: '{{ old('longitude') }}', err: '' }">
        <h2 class="text-base font-bold text-slate-900 mb-3">Work sites</h2>
        <ul class="divide-y divide-slate-100 mb-4">
            @forelse($sites as $site)
                <li class="py-2.5 flex items-center gap-3 text-sm {{ $site->is_active ? '' : 'opacity-60' }}">
                    <span class="flex-1 min-w-0"><span class="font-semibold text-slate-900">{{ $site->name }}</span>
                        <span class="block text-xs text-slate-500">@if($site->town){{ \App\Support\ZambiaPlaces::label($site->town) }} � @endif{{ number_format($site->latitude, 5) }}, {{ number_format($site->longitude, 5) }} • within {{ number_format($site->radius_m) }} m</span></span>
                    <form method="POST" action="{{ route('attendance.sites.update', $site) }}">@csrf @method('PATCH')
                        <button name="toggle" value="1" class="text-xs font-semibold {{ $site->is_active ? 'text-slate-600' : 'text-teal-700' }} hover:underline">{{ $site->is_active ? 'Turn off' : 'Turn on' }}</button></form>
                </li>
            @empty
                <li class="py-3 text-sm text-slate-500">No sites yet. Without one, clock-ins are recorded without a location check.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('attendance.sites.store') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <div class="col-span-2"><label class="block text-xs font-semibold text-slate-700 mb-1">Name</label><input name="name" required value="{{ old('name') }}" placeholder="e.g. Kitwe depot" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="col-span-2"><label class="block text-xs font-semibold text-slate-700 mb-1">Town / district</label>@include('partials.town-select', ['name' => 'town', 'value' => old('town')])</div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Latitude</label><input name="latitude" x-model="lat" required inputmode="decimal" placeholder="-12.80243" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Longitude</label><input name="longitude" x-model="lng" required inputmode="decimal" placeholder="28.21323" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Radius (m)</label><input name="radius_m" type="number" min="25" max="5000" value="{{ old('radius_m', 200) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div class="flex items-end">
                <button type="button" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        @click="err = ''; if (!navigator.geolocation) { err = 'This browser cannot share location.'; return; } locating = true; navigator.geolocation.getCurrentPosition(p => { lat = p.coords.latitude.toFixed(7); lng = p.coords.longitude.toFixed(7); locating = false }, () => { err = 'Location not shared.'; locating = false }, { enableHighAccuracy: true, timeout: 15000 })"
                        x-text="locating ? 'Locating…' : 'Use where I am now'"></button>
            </div>
            <p x-show="err" x-text="err" class="col-span-2 text-xs text-rose-600"></p>
            <button class="col-span-2 px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Add site</button>
        </form>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Shift times</h2>
        <ul class="divide-y divide-slate-100 mb-4">
            @forelse($templates as $t)
                <li class="py-2.5 flex items-center gap-3 text-sm {{ $t->is_active ? '' : 'opacity-60' }}">
                    <span class="flex-1"><span class="font-semibold text-slate-900">{{ $t->name }}</span> @if($t->is_night)<span class="ml-1 px-1.5 py-0.5 rounded bg-navy text-white text-[10px] font-semibold">Night</span>@endif
                        <span class="block text-xs text-slate-500">{{ $t->timesLabel() }}{{ $t->crossesMidnight() ? ' (next day)' : '' }} • {{ rtrim(rtrim(number_format($t->paidHours(), 2), '0'), '.') }} paid hours{{ $t->break_minutes ? ' after a '.$t->break_minutes.'-minute break' : '' }}</span></span>
                    <form method="POST" action="{{ route('attendance.templates.update', $t) }}">@csrf @method('PATCH')
                        <button name="toggle" value="1" class="text-xs font-semibold {{ $t->is_active ? 'text-slate-600' : 'text-teal-700' }} hover:underline">{{ $t->is_active ? 'Turn off' : 'Turn on' }}</button></form>
                </li>
            @empty
                <li class="py-3 text-sm text-slate-500">No shift times yet.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('attendance.templates.store') }}" class="grid grid-cols-2 gap-3">
            @csrf
            <div class="col-span-2"><label class="block text-xs font-semibold text-slate-700 mb-1">Name</label><input name="name" required placeholder="e.g. Day" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Starts</label><input type="time" name="start_time" required value="07:00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Ends</label><input type="time" name="end_time" required value="15:00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <div><label class="block text-xs font-semibold text-slate-700 mb-1">Unpaid break (min)</label><input type="number" name="break_minutes" min="0" max="180" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
            <label class="flex items-end gap-2 pb-2 text-sm text-slate-700"><input type="checkbox" name="is_night" value="1"> Night shift (earns night allowance)</label>
            <button class="col-span-2 px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Add shift</button>
        </form>
        <p class="mt-3 text-xs text-slate-400">Night allowance uses the pay component with code <strong>{{ config('attendance.night_component_code') }}</strong> (per shift). Add it in Settings → Pay components if you pay one.</p>
    </section>
</div>
@endsection
