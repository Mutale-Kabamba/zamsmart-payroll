@extends('layouts.app')
@section('title', 'My Leave — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Leave &amp; Time Off</h1>
    <p class="text-sm text-slate-500">Check your balances, submit new leave requests, or withdraw upcoming requests.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Request Leave Form --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 min-w-0 overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-3">Request Leave</h2>
        <div class="grid grid-cols-2 gap-2 mb-4">
            @foreach($leaveBalances as $row)
                @continue($row['balance'] === null)
                <div class="rounded-lg bg-slate-50 border border-slate-100 px-3 py-2">
                    <div class="text-[11px] text-slate-500 truncate">{{ $row['type']->name }}</div>
                    <div class="text-sm font-bold {{ $row['available'] < 0 ? 'text-red-600' : 'text-navy' }}">{{ rtrim(rtrim(number_format($row['available'], 1), '0'), '.') }} <span class="text-[11px] font-normal text-slate-500">days left</span></div>
                </div>
            @endforeach
        </div>
        @error('leave')<p class="mb-2 text-xs text-red-600">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('portal.leave.store') }}" x-data="leaveDays(@js($holidays), @js($employee->schedule()?->forJs((int) $employee->schedule_offset)))" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Leave Type</label>
                <select name="leave_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($leaveBalances as $code => $row)
                        <option value="{{ $code }}" @selected(old('leave_type') === $code)>{{ $row['type']->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col sm:grid sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label for="portal-start-date" class="block text-xs font-semibold text-slate-700 mb-1">First day</label>
                    <input id="portal-start-date" type="date" name="start_date" x-model="start" required class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
                </div>
                <div class="min-w-0">
                    <label for="portal-end-date" class="block text-xs font-semibold text-slate-700 mb-1">Last day</label>
                    <input id="portal-end-date" type="date" name="end_date" x-model="end" required class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700" x-show="start && start === end"><input type="checkbox" name="half_day" value="1" x-model="half"> Half day only</label>
            <p class="text-xs text-slate-600" x-show="start && end"><strong class="text-navy" x-text="label()"></strong></p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason</label>
                <input name="reason" value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Submit Request</button>
        </form>
    </div>

    {{-- Full Leave History --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">My Leave History</h2>
        <div class="space-y-2.5 text-sm">
            @forelse($leaveRequests as $req)
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                    <div>
                        <span class="font-semibold text-slate-900">{{ $leaveBalances[$req->leave_type]['type']->name ?? ucfirst($req->leave_type) }}</span>
                        <span class="text-slate-400">•</span>
                        <span class="tabular-nums font-medium">{{ rtrim(rtrim(number_format($req->days, 1), '0'), '.') }} {{ $req->days == 1.0 ? 'day' : 'days' }}</span>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $req->start_date->format('d M Y') }} – {{ $req->end_date->format('d M Y') }}</div>
                        @if($req->reason)
                            <div class="text-xs text-slate-600 mt-1">{{ $req->reason }}</div>
                        @endif
                    </div>
                    <div class="sm:text-right flex sm:flex-col items-center sm:items-end justify-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ match($req->status) { 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700', 'cancelled' => 'bg-slate-100 text-slate-500', default => 'bg-amber-100 text-amber-700' } }}">
                            {{ strtoupper($req->status) }}
                        </span>
                        @if($req->status === 'pending' || ($req->status === 'approved' && $req->start_date->isFuture()))
                            <form method="POST" action="{{ route('portal.leave.cancel', $req) }}" data-confirm="Withdraw this leave request?">
                                @csrf
                                <button class="text-xs text-red-600 hover:underline font-medium">Withdraw</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="calendar" title="No leave requests yet" compact>
                    Use the form to ask for leave. Each request and its approval status shows here.
                </x-ui.empty-state>
            @endforelse
        </div>
    </div>
</div>
@include('partials.leave-days-script')
@endsection
