@extends('layouts.app')
@section('title', $schedule->name.' — Working hours — ZamSmart Payroll')

@section('content')
@php
    $canEdit = auth()->user()->can('manage-settings');
    $shiftData = $shifts->mapWithKeys(fn ($s) => [$s->id => ['name' => $s->name, 'times' => $s->timesLabel(), 'hours' => $s->paidHours(), 'half' => $s->is_half_day, 'night' => $s->is_night]]);
@endphp
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('settings.working-hours.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">← Working hours</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $schedule->name }}</h1>
    <p class="text-sm text-slate-500">{{ $schedule->summary() }}</p>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('settings.working-hours.update', $schedule) }}"
      x-data="scheduleBuilder(@js([
          'kind' => old('kind', $schedule->kind),
          'days' => array_map(fn ($d) => $d === null ? '' : (string) $d, old('days', $schedule->days)),
          'anchor' => old('anchor_date', $schedule->anchor_date?->toDateString() ?? now()->startOfWeek()->toDateString()),
          'shifts' => $shiftData,
      ]))"
      class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    @csrf @method('PUT')
    <fieldset @disabled(! $canEdit) class="space-y-5">
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
                <input name="name" value="{{ old('name', $schedule->name) }}" required maxlength="80" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <span class="block text-xs font-semibold text-slate-700 mb-1">Type</span>
                <div class="flex gap-2">
                    @foreach(\App\Models\WorkSchedule::KINDS as $value => $label)
                        <label class="flex-1 flex items-center gap-2 rounded-lg border px-3 py-2 text-sm cursor-pointer" :class="kind === '{{ $value }}' ? 'border-accent bg-accent/10 text-navy font-semibold' : 'border-slate-300 text-slate-600'">
                            <input type="radio" name="kind" value="{{ $value }}" x-model="kind" @change="setKind('{{ $value }}')" class="sr-only"> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div x-show="kind === 'rotating'" x-cloak class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cycle length (days)</label>
                    <input type="number" min="2" max="{{ \App\Models\WorkSchedule::MAX_CYCLE }}" :value="days.length" @change="resize(Number($event.target.value))" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Day 1 falls on</label>
                    <input type="date" name="anchor_date" x-model="anchor" :disabled="kind !== 'rotating'" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        @if($shifts->isEmpty())
            <p class="text-sm text-slate-500">Add your shifts first on the <a href="{{ route('settings.working-hours.index') }}" class="font-semibold text-teal-700 hover:underline">Working hours</a> page.</p>
        @endif

        <div>
            <div class="flex flex-wrap items-end justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-700" x-text="kind === 'weekly' ? 'Each day of the week' : 'Each day of the cycle'"></span>
                @if($canEdit)
                    <div x-show="kind === 'rotating'" x-cloak class="flex flex-wrap items-center gap-1.5 text-xs text-slate-600">
                        Fill days <input type="number" min="1" :max="days.length" x-model.number="fillFrom" class="w-14 rounded border border-slate-300 px-1.5 py-1">
                        to <input type="number" min="1" :max="days.length" x-model.number="fillTo" class="w-14 rounded border border-slate-300 px-1.5 py-1">
                        with <select x-model="fillWith" class="rounded border border-slate-300 px-1.5 py-1">
                            <option value="">Off</option>
                            <template x-for="(s, id) in shifts" :key="id"><option :value="id" x-text="s.name"></option></template>
                        </select>
                        <button type="button" @click="fill()" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 font-semibold">Fill</button>
                    </div>
                @endif
            </div>
            <div class="grid gap-2 grid-cols-2 sm:grid-cols-4 lg:grid-cols-7">
                <template x-for="(value, i) in days" :key="i">
                    <label class="rounded-lg border p-2 text-xs" :class="value ? 'border-teal-200 bg-teal-50/60' : 'border-slate-200 bg-slate-50'">
                        <span class="block font-semibold text-slate-800" x-text="dayLabel(i)"></span>
                        <select :name="'days[' + i + ']'" x-model="days[i]" class="mt-1 w-full rounded border border-slate-300 bg-white px-1.5 py-1 text-xs">
                            <option value="">Off</option>
                            <template x-for="(s, id) in shifts" :key="id"><option :value="id" x-text="s.name + ' ' + s.times" :selected="String(id) === String(value)"></option></template>
                        </select>
                    </label>
                </template>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 justify-between rounded-lg bg-slate-50 px-4 py-3 text-sm">
            <p class="text-slate-700">
                <strong class="tabular-nums text-navy" x-text="fmt(weeklyHours())"></strong> paid hours a week on average,
                <strong class="tabular-nums text-navy" x-text="fmt(daysPerWeek())"></strong> working days a week.
                <span class="block text-xs text-slate-500">Check this against the hours in your contracts and the minimum wage order for your sector.</span>
            </p>
            <label class="flex items-center gap-2 text-sm text-slate-700 whitespace-nowrap"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $schedule->is_default))> Default for anyone not on another schedule</label>
        </div>
        @if($canEdit)
            <button class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save schedule</button>
        @endif
    </fieldset>
</form>

{{-- Who works it --}}
<form method="POST" action="{{ route('settings.working-hours.assign', $schedule) }}" class="bg-white rounded-xl border border-slate-200 p-5">
    @csrf
    <h2 class="text-base font-bold text-slate-900">Who works this schedule</h2>
    <p class="text-sm text-slate-500 mb-3">
        @if($schedule->isRotating())
            On a rotation, set the cycle day each person is on when day 1 falls ({{ $schedule->anchor_date?->format('D d M Y') }}). Staggered crews keep the site covered, e.g. crew A on day 1, crew B on day 8.
        @else
            Tick everyone who works these hours. Ticking someone moves them off any other schedule.
        @endif
    </p>
    <fieldset @disabled(! $canEdit)>
        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 rounded-lg border border-slate-200">
            @forelse($employees as $e)
                @php $on = $e->work_schedule_id === $schedule->id; @endphp
                <div class="flex items-center gap-3 px-3 py-2 text-sm" x-data="{ on: @js($on) }">
                    <label class="flex-1 min-w-0 flex items-center gap-2">
                        <input type="checkbox" name="employees[{{ $e->id }}][on]" value="1" x-model="on">
                        <span class="truncate">{{ $e->full_name }} <span class="text-xs text-slate-400">{{ $e->job_title }}</span></span>
                    </label>
                    <span class="text-xs text-slate-400 hidden sm:inline">
                        @if($on) On this schedule @elseif($e->workSchedule) Now: {{ $e->workSchedule->name }} @elseif($schedule->is_default) Default @else No schedule @endif
                    </span>
                    @if($schedule->isRotating())
                        <label class="text-xs text-slate-600 flex items-center gap-1" x-show="on">Starts on day
                            <input type="number" name="employees[{{ $e->id }}][start_day]" min="1" max="{{ $schedule->length() }}" value="{{ $on ? $e->schedule_offset + 1 : 1 }}" class="w-16 rounded border border-slate-300 px-1.5 py-1">
                        </label>
                    @endif
                </div>
            @empty
                <p class="px-3 py-3 text-sm text-slate-500">No active employees yet.</p>
            @endforelse
        </div>
        @if($canEdit && $employees->isNotEmpty())
            <button class="mt-4 px-5 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Save who works it</button>
        @endif
    </fieldset>
</form>

<script>
    window.scheduleBuilder = window.scheduleBuilder || function (init) {
        const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        return {
            kind: init.kind,
            days: init.days,
            anchor: init.anchor,
            shifts: init.shifts || {},
            fillFrom: 1, fillTo: 5, fillWith: '',
            setKind(kind) {
                if (kind === 'weekly') this.resize(7);
            },
            resize(n) {
                n = Math.max(2, Math.min({{ \App\Models\WorkSchedule::MAX_CYCLE }}, n || 2));
                if (this.kind === 'weekly') n = 7;
                while (this.days.length < n) this.days.push('');
                this.days.splice(n);
            },
            fill() {
                const from = Math.max(1, this.fillFrom), to = Math.min(this.days.length, this.fillTo);
                for (let i = from - 1; i < to; i++) this.days[i] = String(this.fillWith);
            },
            dayLabel(i) {
                if (this.kind === 'weekly') return weekdays[i];
                if (!this.anchor) return 'Day ' + (i + 1);
                const d = new Date(this.anchor + 'T00:00:00');
                d.setDate(d.getDate() + i);
                return 'Day ' + (i + 1) + ' · ' + weekdays[(d.getDay() + 6) % 7] + ' ' + d.getDate();
            },
            value(id) {
                const s = id ? this.shifts[id] : null;
                return s ? (s.half ? 0.5 : 1) : 0;
            },
            weeklyHours() {
                const total = this.days.reduce((sum, id) => sum + (id && this.shifts[id] ? Number(this.shifts[id].hours) : 0), 0);
                return total / Math.max(1, this.days.length) * 7;
            },
            daysPerWeek() {
                return this.days.reduce((sum, id) => sum + this.value(id), 0) / Math.max(1, this.days.length) * 7;
            },
            fmt(n) {
                return (Math.round(n * 10) / 10).toString();
            },
        };
    };
</script>
@endsection
