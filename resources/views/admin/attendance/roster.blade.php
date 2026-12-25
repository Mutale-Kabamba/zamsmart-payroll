@extends('layouts.app')
@section('title', 'Rota — ZamSmart Payroll')

@section('content')
@include('admin.attendance._tabs', ['heading' => 'Rota', 'intro' => 'Draft shifts from a pattern, check them, then publish. Staff only see published shifts.'])

@if($swaps->isNotEmpty())
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
        <h2 class="text-sm font-bold text-amber-900 mb-2">Shift swaps waiting for you ({{ $swaps->count() }})</h2>
        <ul class="space-y-2">
            @foreach($swaps as $swap)
                @php $mine = $swap->requesterAssignment; $theirs = $swap->colleagueAssignment; @endphp
                <li class="flex flex-col sm:flex-row sm:items-center gap-2 text-sm">
                    <span class="flex-1 text-amber-900">
                        <strong>{{ $mine->employee->full_name }}</strong> {{ $theirs ? 'swaps' : 'gives' }} {{ $mine->work_date->format('D d M') }} ({{ $mine->template->name }})
                        {{ $theirs ? 'for '.$swap->colleague->full_name."'s ".$theirs->work_date->format('D d M').' ('.$theirs->template->name.')' : 'to '.$swap->colleague->full_name }}.
                        @if($swap->note)<span class="text-amber-700">“{{ $swap->note }}”</span>@endif
                    </span>
                    <form method="POST" action="{{ route('attendance.swaps.decide', $swap) }}" class="flex gap-2">
                        @csrf
                        <button name="decision" value="approve" class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Approve</button>
                        <button name="decision" value="reject" class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-900 text-xs font-semibold">Reject</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
    <div class="flex items-center gap-2 justify-center">
        <a href="{{ route('attendance.roster', ['week' => $week->copy()->subWeek()->toDateString()]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-sm" aria-label="Previous week">‹</a>
        <span class="text-sm font-semibold text-slate-800">Week of {{ $week->format('d M Y') }}</span>
        <a href="{{ route('attendance.roster', ['week' => $week->copy()->addWeek()->toDateString()]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-sm" aria-label="Next week">›</a>
    </div>
    <form method="POST" action="{{ route('attendance.roster.publish') }}" class="flex items-center gap-2 justify-center">
        @csrf
        <input type="hidden" name="from" value="{{ $week->toDateString() }}">
        @if($unpublished)<span class="text-xs text-amber-700 font-semibold">{{ $unpublished }} draft {{ Str::plural('shift', $unpublished) }} not yet published</span>@endif
        <button name="weeks" value="1" class="px-3 py-1.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-xs font-semibold">Publish this week</button>
        <button name="weeks" value="4" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700">Publish 4 weeks</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto mb-8">
    <table class="w-full text-xs">
        <thead class="bg-slate-50 text-slate-500">
            <tr>
                <th scope="col" class="px-3 py-2 text-left font-semibold">Employee</th>
                @foreach($days as $d)
                    <th scope="col" class="px-2 py-2 font-semibold {{ $d->isToday() ? 'text-navy' : '' }} {{ \App\Support\LeaveCalendar::isHoliday($d) ? 'bg-amber-50' : '' }}">{{ $d->format('D') }}<span class="block font-normal">{{ $d->format('d M') }}</span></th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($employees as $e)
                <tr>
                    <th scope="row" class="px-3 py-2 text-left font-semibold text-slate-800 whitespace-nowrap">{{ $e->full_name }}</th>
                    @foreach($days as $d)
                        @php $s = $shifts->get($e->id.'|'.$d->toDateString())?->first(); @endphp
                        <td class="px-1.5 py-1.5 text-center">
                            @if($s)
                                <span class="inline-block w-full rounded-md px-1.5 py-1 font-semibold {{ $s->template->is_night ? 'bg-navy text-white' : 'bg-accent/15 text-navy' }} {{ $s->published_at ? '' : 'border border-dashed border-amber-400 opacity-80' }}"
                                      title="{{ $s->template->name }} {{ $s->template->timesLabel() }}{{ $s->published_at ? '' : ' (draft)' }}">{{ $s->template->name }}<span class="block font-normal text-[10px]">{{ $s->template->timesLabel() }}</span></span>
                            @else
                                <span class="text-slate-300">off</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="8" class="p-8 text-center text-slate-500">No active employees.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5" x-data="{ pattern: '{{ old('pattern', 'weekdays') }}' }">
    <h2 class="text-base font-bold text-slate-900 mb-1">Draft shifts from a pattern</h2>
    @if($templates->isEmpty())
        <p class="text-sm text-slate-500">First <a href="{{ route('attendance.setup') }}" class="font-semibold text-teal-700 hover:underline">add your shift times</a> (e.g. Day 07:00–15:00, Night 19:00–07:00).</p>
    @else
        <p class="text-sm text-slate-500 mb-4">Draft shifts already in the range are replaced; published shifts stay as they are.</p>
        <form method="POST" action="{{ route('attendance.roster.generate') }}" class="grid gap-4 md:grid-cols-3">
            @csrf
            <fieldset class="md:row-span-3">
                <legend class="block text-xs font-semibold text-slate-700 mb-1">Employees</legend>
                <div class="max-h-56 overflow-y-auto rounded-lg border border-slate-200 p-2 space-y-1">
                    @foreach($employees as $e)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="employee_ids[]" value="{{ $e->id }}" @checked(in_array($e->id, old('employee_ids', [])))> {{ $e->full_name }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pattern</label>
                <select name="pattern" x-model="pattern" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach($patterns as $key => $p)<option value="{{ $key }}">{{ $p['label'] }}</option>@endforeach
                </select>
                <input x-show="pattern === 'custom'" x-cloak name="custom_cycle" value="{{ old('custom_cycle') }}" placeholder="e.g. DDNNOOOO" class="mt-2 w-full rounded-lg border border-slate-300 px-2 py-2 text-sm uppercase">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="block text-xs font-semibold text-slate-700 mb-1">Start</label><input type="date" name="start_date" min="{{ today()->toDateString() }}" value="{{ old('start_date', $week->isPast() ? today()->toDateString() : $week->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm"></div>
                <div><label class="block text-xs font-semibold text-slate-700 mb-1">For</label>
                    <select name="weeks" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">@foreach([1, 2, 4, 8] as $w)<option value="{{ $w }}" @selected(old('weeks', 4) == $w)>{{ $w }} {{ Str::plural('week', $w) }}</option>@endforeach</select></div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Day shift</label>
                <select name="day_template_id" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach($templates->where('is_night', false)->merge($templates->where('is_night', true)) as $t)<option value="{{ $t->id }}">{{ $t->name }} {{ $t->timesLabel() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Night shift <span class="font-normal text-slate-400">(for patterns with nights)</span></label>
                <select name="night_template_id" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="">—</option>
                    @foreach($templates->where('is_night', true) as $t)<option value="{{ $t->id }}">{{ $t->name }} {{ $t->timesLabel() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Work site</label>
                <select name="work_site_id" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="">Nearest site</option>
                    @foreach($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-start-3 flex items-end"><button class="w-full px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Draft shifts</button></div>
        </form>
    @endif
</div>
@endsection
