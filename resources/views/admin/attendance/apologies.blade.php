@extends('layouts.app')
@section('title', 'Apologies — ZamSmart Payroll')

@section('content')
@include('admin.attendance._tabs', ['heading' => 'Apologies & Excuses', 'intro' => 'Review employee apologies (late, unwell, absent, or remote/offsite). Approved remote requests bypass the geofence check for that day.'])

<div class="flex flex-wrap gap-2 mb-4 text-xs font-semibold">
    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'all' => 'All'] as $key => $label)
        <a href="{{ route('attendance.apologies.index', ['status' => $key]) }}"
           class="px-3 py-1.5 rounded-full {{ $status === $key ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent' }}">
            {{ $label }}@if($key === 'pending' && $pendingCount > 0) ({{ $pendingCount }}) @endif
        </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
    @forelse($apologies as $apology)
        <div class="p-4 flex flex-col md:flex-row md:items-center gap-3">
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-slate-900">{{ $apology->employee->full_name }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-700">{{ $apology->typeLabel() }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ match($apology->status) { 'approved' => 'bg-emerald-100 text-emerald-700', 'declined' => 'bg-rose-100 text-rose-700', default => 'bg-amber-100 text-amber-800' } }}">{{ ucfirst($apology->status) }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">{{ $apology->work_date->format('D d M Y') }} • {{ $apology->employee->staff_no }}</p>
                <p class="text-sm text-slate-700 mt-1">{{ $apology->reason }}</p>
                @if($apology->decided_at)
                    <p class="text-[11px] text-slate-400 mt-1">{{ ucfirst($apology->status) }} by {{ $apology->decider?->name ?? 'HR' }} on {{ $apology->decided_at->format('d M H:i') }}@if($apology->decision_note) — {{ $apology->decision_note }}@endif</p>
                @endif
            </div>
            @if($apology->status === 'pending')
                <form method="POST" action="{{ route('attendance.apologies.decide', $apology) }}" class="flex flex-col sm:flex-row gap-2 shrink-0">
                    @csrf
                    <input name="decision_note" maxlength="255" placeholder="Optional note" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <button name="decision" value="approve" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Approve</button>
                    <button name="decision" value="decline" class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Decline</button>
                </form>
            @endif
        </div>
    @empty
        <div class="p-10 text-center text-sm text-slate-500">No {{ $status === 'all' ? '' : $status }} apologies found.</div>
    @endforelse
</div>

@if($apologies->hasPages())
    <div class="mt-4">{{ $apologies->withQueryString()->links() }}</div>
@endif
@endsection
