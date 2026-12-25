@extends('layouts.app')
@section('title', 'Attendance — ZamSmart Payroll')

@section('content')
@include('admin.attendance._tabs', ['heading' => 'Attendance', 'intro' => 'Who is on shift, who has finished, and who has not clocked in. Correct any entry; every change keeps its reason.'])

@php
    $local = fn ($t) => \App\Services\AttendanceService::local($t);
    $statusUi = [
        'on_shift' => ['On shift', 'bg-emerald-100 text-emerald-700'],
        'done' => ['Clocked out', 'bg-slate-100 text-slate-700'],
        'missing' => ['Not clocked in', 'bg-rose-100 text-rose-700'],
        'due' => ['Starts later', 'bg-sky-100 text-sky-700'],
        'leave' => ['On leave', 'bg-amber-100 text-amber-800'],
        'off' => ['Not rostered', 'bg-slate-100 text-slate-500'],
    ];
@endphp

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
    <form method="GET" class="flex items-center gap-2 justify-center">
        <a href="{{ route('attendance.index', ['date' => $date->copy()->subDay()->toDateString()]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-sm" aria-label="Previous day">‹</a>
        <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="Day">
        <a href="{{ route('attendance.index', ['date' => $date->copy()->addDay()->toDateString()]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-sm" aria-label="Next day">›</a>
        @unless($date->toDateString() === $local(now())->toDateString())<a href="{{ route('attendance.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Today</a>@endunless
    </form>
    <div class="flex flex-wrap justify-center gap-2 text-xs">
        @foreach(['on_shift', 'done', 'missing', 'leave'] as $s)
            <span class="px-2.5 py-1 rounded-full font-semibold {{ $statusUi[$s][1] }}">{{ $counts[$s] ?? 0 }} {{ strtolower($statusUi[$s][0]) }}</span>
        @endforeach
        @if($flagged)<span class="px-2.5 py-1 rounded-full font-semibold bg-amber-100 text-amber-800">{{ $flagged }} to check</span>@endif
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
    @forelse($rows as $row)
        @php $e = $row['employee']; @endphp
        <div x-data="{ edit: false }" class="p-4">
            <div class="flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-slate-900">{{ $e->full_name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusUi[$row['status']][1] }}">{{ $statusUi[$row['status']][0] }}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ $e->staff_no }}
                        @if($row['shift']) • {{ $row['shift']->template->name }} {{ $row['shift']->template->timesLabel() }}{{ $row['shift']->site ? ' at '.$row['shift']->site->name : '' }} @endif
                    </div>
                    @foreach($row['records'] as $r)
                        <div class="text-xs mt-1 flex flex-wrap items-center gap-x-2 {{ $r->isFlagged() ? 'text-amber-800' : 'text-slate-600' }}">
                            <span class="font-semibold tabular-nums">{{ $local($r->clock_in_at)->format('H:i') }} – {{ $r->clock_out_at ? $local($r->clock_out_at)->format('H:i') : 'now' }}</span>
                            @if($r->hours_worked !== null)<span>{{ number_format($r->hours_worked, 2) }} h</span>@endif
                            @if($r->break_minutes_deducted)<span>({{ $r->break_minutes_deducted }} min lunch deducted)</span>@endif
                            @if($r->overtime_normal_hours > 0)<span>OT {{ number_format($r->overtime_normal_hours, 2) }} h</span>@endif
                            @if($r->overtime_holiday_hours > 0)<span>holiday/rest OT {{ number_format($r->overtime_holiday_hours, 2) }} h</span>@endif
                            @if($r->away_since_at && ! $r->clock_out_at)<span class="text-amber-700 font-semibold">• left site at {{ $local($r->away_since_at)->format('H:i') }} (auto-out pending)</span>@endif
                            @if($r->in_within_geofence === false)<span>• outside site{{ $r->in_distance_m ? ' ('.number_format($r->in_distance_m).' m away)' : ' (no location shared)' }}</span>@endif
                            @if($r->out_within_geofence === false)<span>• clocked out away from site</span>@endif
                            @if($r->source === 'auto_geofence_out')<span class="font-semibold text-amber-800">• {{ $r->auto_note ?: 'auto-clocked out after leaving site' }}</span>@endif
                            @if($r->source === 'manual')<span>• corrected by {{ $r->editor?->name ?? 'HR' }}: {{ $r->edit_reason }}</span>@endif
                            @if($r->source === 'offline')<span>• sent later from a phone without signal (phone's time)</span>@endif
                        </div>
                    @endforeach
                </div>
                <button type="button" @click="edit = ! edit" class="self-center px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $row['records']->isEmpty() ? 'Add entry' : 'Correct' }}
                </button>
            </div>
            @php $r = $row['records']->last(); @endphp
            <form x-show="edit" x-cloak method="POST" action="{{ route('attendance.correct') }}" class="mt-3 grid gap-3 sm:grid-cols-4 items-end border-t border-slate-100 pt-3">
                @csrf
                <input type="hidden" name="employee_id" value="{{ $e->id }}">
                @if($r)<input type="hidden" name="record_id" value="{{ $r->id }}">@endif
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Clock in</label>
                    <input type="datetime-local" name="clock_in" required value="{{ $r ? $local($r->clock_in_at)->format('Y-m-d\TH:i') : $date->format('Y-m-d').'T'.($row['shift']?->template->start_time ?? '08:00') }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Clock out</label>
                    <input type="datetime-local" name="clock_out" value="{{ $r?->clock_out_at ? $local($r->clock_out_at)->format('Y-m-d\TH:i') : '' }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Reason (kept on record)</label>
                    <input name="reason" required minlength="4" maxlength="255" placeholder="e.g. Forgot to clock out" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <button class="px-3 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-xs font-semibold">Save</button>
            </form>
        </div>
    @empty
        <div class="p-10 text-center text-sm text-slate-500">Nobody is rostered or has clocked in on {{ $date->format('l d M') }}. <a href="{{ route('attendance.roster') }}" class="font-semibold text-teal-700 hover:underline">Build a rota</a></div>
    @endforelse
</div>
@endsection
