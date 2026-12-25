@extends('layouts.app')
@section('title', 'Sites & shifts — ZamSmart Payroll')

@section('content')
@include('admin.attendance._tabs', ['heading' => 'Sites & shifts', 'intro' => 'Where people work, and the work schedules you roster from. Clock-ins away from every site are kept but flagged for you.'])

<div class="grid gap-6 lg:grid-cols-2">
    <section class="bg-white rounded-xl border border-slate-200 p-5" x-data="{ locating: false, lat: '{{ old('latitude') }}', lng: '{{ old('longitude') }}', err: '' }">
        <h2 class="text-base font-bold text-slate-900 mb-3">Work sites</h2>
        <ul class="divide-y divide-slate-100 mb-4">
            @forelse($sites as $site)
                <li class="py-2.5 flex items-center gap-3 text-sm {{ $site->is_active ? '' : 'opacity-60' }}">
                    <span class="flex-1 min-w-0"><span class="font-semibold text-slate-900">{{ $site->name }}</span>
                        <span class="block text-xs text-slate-500">@if($site->town){{ \App\Support\ZambiaPlaces::label($site->town) }} • @endif{{ number_format($site->latitude, 5) }}, {{ number_format($site->longitude, 5) }} • within {{ number_format($site->radius_m) }} m</span></span>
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
        <h2 class="text-base font-bold text-slate-900 mb-1">Shifts &amp; work schedules</h2>
        <p class="text-sm text-slate-500 mb-3">Your shifts (Morning, Afternoon, Night, Saturday half day…) and the schedules built from them are set up once, under Settings → Working hours. Rosters are drafted from each person's schedule.</p>
        <ul class="divide-y divide-slate-100 mb-4 text-sm">
            @forelse($schedules as $schedule)
                <li class="py-2"><span class="font-semibold text-slate-900">{{ $schedule->name }}</span>@if($schedule->is_default) <span class="ml-1 px-1.5 py-0.5 rounded bg-navy text-white text-[10px] font-semibold">Default</span>@endif
                    <span class="block text-xs text-slate-500">{{ $schedule->summary() }}</span></li>
            @empty
                <li class="py-2 text-slate-500">No work schedule yet.</li>
            @endforelse
        </ul>
        <a href="{{ route('settings.working-hours.index') }}" class="inline-block px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Working hours →</a>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 p-5 lg:col-span-2">
        <h2 class="text-base font-bold text-slate-900 mb-1">Smart Clock-In &amp; Auto Clock-Out</h2>
        <p class="text-sm text-slate-500 mb-4">Control geofence enforcement, end-of-shift prompts, and how long an employee must be away from site past COB before being auto-clocked out (capped at shift end when they leave within that window).</p>
        <form method="POST" action="{{ route('attendance.settings.update') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            @csrf @method('PATCH')
            <label class="flex items-start gap-2.5 text-sm text-slate-700 sm:col-span-2">
                <input type="checkbox" name="require_geofence_clock_in" value="1" @checked($company?->require_geofence_clock_in ?? true) class="mt-0.5 rounded border-slate-300 text-navy">
                <span><strong class="block text-slate-900">Require workplace location to clock in</strong>
                    <span class="text-xs text-slate-500">Blocks clock-in outside the site radius unless the employee has an approved remote apology or geofence bypass.</span></span>
            </label>
            <label class="flex items-start gap-2.5 text-sm text-slate-700 sm:col-span-2">
                <input type="checkbox" name="shift_prompts_enabled" value="1" @checked($company?->shift_prompts_enabled ?? true) class="mt-0.5 rounded border-slate-300 text-navy">
                <span><strong class="block text-slate-900">Send push notifications for shift start &amp; COB</strong>
                    <span class="text-xs text-slate-500">Prompts subscribed devices on arrival and at end of shift. Skips public holidays, leave, and approved apologies.</span></span>
            </label>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Away after COB before auto-out (min)</label>
                <input type="number" name="auto_clock_out_after_away_minutes" min="5" max="180" required value="{{ old('auto_clock_out_after_away_minutes', $company?->auto_clock_out_after_away_minutes ?? 20) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Max GPS inaccuracy (m)</label>
                <input type="number" name="geofence_max_accuracy_m" min="25" max="1000" required value="{{ old('geofence_max_accuracy_m', $company?->geofence_max_accuracy_m ?? 150) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button class="px-5 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Save smart settings</button>
            </div>
        </form>
    </section>
</div>
@endsection
