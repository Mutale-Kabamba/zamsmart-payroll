@extends('layouts.app')
@section('title', 'Working hours — ZamSmart Payroll')

@section('content')
@php $canEdit = auth()->user()->can('manage-settings'); @endphp
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">← Settings</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">Working hours</h1>
    <p class="text-sm text-slate-500">Tell ZamSmart how your business works. Leave days, the day rate for unpaid days, overtime and rosters all follow the schedule each person is on.</p>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

{{-- Schedules --}}
<section class="mb-8">
    <h2 class="text-base font-bold text-slate-900 mb-3">Your work schedules</h2>
    @if($schedules->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-6 text-sm text-slate-600 text-center sm:text-left">
            No work schedule yet, so leave and pay assume <strong>Monday to Friday</strong> and 22 working days a month.
            @if($canEdit) Pick how you work below to set one up. @endif
        </div>
    @else
        @if($unassigned)
            <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ $unassigned }} {{ Str::plural('person', $unassigned) }} {{ $unassigned === 1 ? 'is' : 'are' }} not on any schedule. Make one schedule the default, or tick them on a schedule.
            </div>
        @endif
        <div class="grid gap-3 md:grid-cols-2">
            @foreach($schedules as $schedule)
                <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col gap-2 {{ $schedule->is_active ? '' : 'opacity-60' }}">
                    <div class="flex items-start gap-2">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-slate-900">{{ $schedule->name }}
                                @if($schedule->is_default)<span class="ml-1 px-1.5 py-0.5 rounded bg-navy text-white text-[10px] font-semibold align-middle">Default</span>@endif
                                @if($schedule->isRotating())<span class="ml-1 px-1.5 py-0.5 rounded bg-accent/15 text-navy text-[10px] font-semibold align-middle">Rotating</span>@endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $schedule->summary() }}</div>
                        </div>
                        <a href="{{ route('settings.working-hours.edit', $schedule) }}" class="text-xs font-semibold text-teal-700 hover:underline whitespace-nowrap">{{ $canEdit ? 'Edit' : 'View' }} →</a>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                        <span><strong class="text-slate-900 tabular-nums">{{ rtrim(rtrim(number_format($schedule->weeklyHours(), 1), '0'), '.') }}</strong> hours a week</span>
                        <span><strong class="text-slate-900 tabular-nums">{{ rtrim(rtrim(number_format($schedule->workingDaysPerWeek(), 1), '0'), '.') }}</strong> working days a week</span>
                        <span><strong class="text-slate-900 tabular-nums">{{ $schedule->employees_count }}</strong> {{ Str::plural('person', $schedule->employees_count) }}@if($schedule->is_default) + anyone not on another schedule @endif</span>
                    </div>
                    @if($canEdit)
                        <form method="POST" action="{{ route('settings.working-hours.update', $schedule) }}" class="self-end">@csrf @method('PUT')
                            <button name="toggle" value="1" class="text-xs font-semibold {{ $schedule->is_active ? 'text-slate-500' : 'text-teal-700' }} hover:underline">{{ $schedule->is_active ? 'Turn off' : 'Turn on' }}</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>

{{-- Starting points --}}
@if($canEdit)
<section class="mb-8">
    <h2 class="text-base font-bold text-slate-900">Add a schedule: how does your business work?</h2>
    <p class="text-sm text-slate-500 mb-3">Pick the closest one and set your own hours. You can change any day afterwards, and add more schedules for different groups (e.g. office staff and guards).</p>
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        @foreach($presets as $key => $preset)
            <details class="group bg-white rounded-xl border border-slate-200 open:border-accent open:ring-2 open:ring-accent/20 open:md:col-span-2" @if(old('preset') === $key) open @endif>
                <summary class="list-none cursor-pointer p-4">
                    <span class="block font-semibold text-slate-900">{{ $preset['label'] }}</span>
                    <span class="block text-xs text-slate-500 mt-1">{{ $preset['hint'] }}</span>
                </summary>
                <form method="POST" action="{{ route('settings.working-hours.presets.store') }}" class="px-4 pb-4 space-y-3">
                    @csrf
                    <input type="hidden" name="preset" value="{{ $key }}">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Schedule name</label>
                        <input name="name" value="{{ old('preset') === $key ? old('name') : '' }}" placeholder="{{ $preset['label'] }}" maxlength="80" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    @foreach($preset['shifts'] as $shiftKey => $shift)
                        <fieldset class="grid grid-cols-3 gap-2 items-end">
                            <legend class="col-span-3 text-xs font-semibold text-slate-700 mb-1">{{ $shift['name'] }} @if(! empty($shift['night']))<span class="font-normal text-slate-400">(night)</span>@endif @if(! empty($shift['half_day']))<span class="font-normal text-slate-400">(half day)</span>@endif</legend>
                            <label class="text-[11px] text-slate-500">Starts<input type="time" name="shifts[{{ $shiftKey }}][start]" value="{{ $shift['start'] }}" required class="mt-0.5 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></label>
                            <label class="text-[11px] text-slate-500">Ends<input type="time" name="shifts[{{ $shiftKey }}][end]" value="{{ $shift['end'] }}" required class="mt-0.5 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></label>
                            <label class="text-[11px] text-slate-500">Unpaid break (min)<input type="number" name="shifts[{{ $shiftKey }}][break]" value="{{ $shift['break'] ?? 0 }}" min="0" max="180" class="mt-0.5 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></label>
                        </fieldset>
                    @endforeach
                    @if($preset['kind'] === 'rotating')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Day 1 of the rotation falls on</label>
                            <input type="date" name="anchor_date" value="{{ now()->startOfWeek()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endif
                    <button class="w-full px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Create schedule</button>
                </form>
            </details>
        @endforeach
    </div>
</section>
@endif

{{-- Shifts --}}
<section class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-1">Shifts</h2>
        <p class="text-xs text-slate-500 mb-3">The building blocks of your schedules. Changing a shift's hours changes every schedule that uses it.</p>
        <ul class="divide-y divide-slate-100">
            @forelse($shifts as $t)
                <li class="py-2.5 text-sm {{ $t->is_active ? '' : 'opacity-60' }}" x-data="{ editing: false }">
                    <div class="flex items-center gap-3">
                        <span class="flex-1 min-w-0"><span class="font-semibold text-slate-900">{{ $t->name }}</span>
                            @if($t->is_night)<span class="ml-1 px-1.5 py-0.5 rounded bg-navy text-white text-[10px] font-semibold">Night</span>@endif
                            @if($t->is_half_day)<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Half day</span>@endif
                            <span class="block text-xs text-slate-500">{{ $t->timesLabel() }}{{ $t->crossesMidnight() ? ' (next day)' : '' }} • {{ rtrim(rtrim(number_format($t->paidHours(), 2), '0'), '.') }} paid hours{{ $t->break_minutes ? ' after a '.$t->break_minutes.'-minute break' : '' }}</span></span>
                        @if($canEdit)
                            <button type="button" @click="editing = !editing" class="text-xs font-semibold text-teal-700 hover:underline">Edit</button>
                            <form method="POST" action="{{ route('settings.working-hours.shifts.update', $t) }}">@csrf @method('PATCH')
                                <button name="toggle" value="1" class="text-xs font-semibold {{ $t->is_active ? 'text-slate-500' : 'text-teal-700' }} hover:underline">{{ $t->is_active ? 'Turn off' : 'Turn on' }}</button></form>
                        @endif
                    </div>
                    @if($canEdit)
                        <form x-show="editing" x-cloak method="POST" action="{{ route('settings.working-hours.shifts.update', $t) }}" class="mt-2 grid grid-cols-2 sm:grid-cols-6 gap-2 items-end">
                            @csrf @method('PATCH')
                            <input name="name" value="{{ $t->name }}" required maxlength="60" class="col-span-2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="Name">
                            <input type="time" name="start_time" value="{{ $t->start_time }}" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="Starts">
                            <input type="time" name="end_time" value="{{ $t->end_time }}" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="Ends">
                            <input type="number" name="break_minutes" value="{{ $t->break_minutes }}" min="0" max="180" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="Unpaid break in minutes">
                            <button class="px-3 py-1.5 rounded-lg bg-navy text-white text-xs font-semibold">Save</button>
                            <label class="col-span-2 sm:col-span-3 flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_night" value="1" @checked($t->is_night)> Night shift (earns night allowance)</label>
                            <label class="col-span-2 sm:col-span-3 flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_half_day" value="1" @checked($t->is_half_day)> Counts as half a day</label>
                        </form>
                    @endif
                </li>
            @empty
                <li class="py-3 text-sm text-slate-500">No shifts yet. Creating a schedule from a starting point adds them for you.</li>
            @endforelse
        </ul>
    </div>

    @if($canEdit)
    <form method="POST" action="{{ route('settings.working-hours.shifts.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-2 gap-3 content-start">
        @csrf
        <h2 class="col-span-2 text-base font-bold text-slate-900">Add a shift</h2>
        <div class="col-span-2"><label class="block text-xs font-semibold text-slate-700 mb-1">Name</label><input name="name" required maxlength="60" placeholder="e.g. Afternoon" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Starts</label><input type="time" name="start_time" required value="08:00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Ends</label><input type="time" name="end_time" required value="17:00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
        <div class="col-span-2"><label class="block text-xs font-semibold text-slate-700 mb-1">Unpaid break (minutes)</label><input type="number" name="break_minutes" min="0" max="180" value="60" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
        <label class="col-span-2 flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_night" value="1"> Night shift (earns night allowance)</label>
        <label class="col-span-2 flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_half_day" value="1"> Counts as half a day (e.g. Saturday morning)</label>
        <button class="col-span-2 px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Add shift</button>
        <p class="col-span-2 text-xs text-slate-400">A shift that ends earlier than it starts runs past midnight. Night allowance uses the pay component with code <strong>{{ config('attendance.night_component_code') }}</strong>.</p>
    </form>
    @endif
</section>
@endsection
