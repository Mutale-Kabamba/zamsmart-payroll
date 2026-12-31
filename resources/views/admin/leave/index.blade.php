@extends('layouts.app')
@section('title', 'Leave — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Leave</h1>
        <p class="text-sm text-slate-500">Days are counted Monday to Friday, skipping Zambian public holidays. Approved unpaid leave feeds into the next payroll draft.</p>
    </div>
    @can('manage-settings')
        <a href="{{ route('settings.leave-types.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">Leave types &amp; holidays →</a>
    @endcan
</div>

@error('leave')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<div x-data="{ tab: '{{ request('tab', 'requests') }}' }">
    <div class="flex flex-wrap gap-2 mb-4 text-sm font-semibold justify-center sm:justify-start">
        <button type="button" @click="tab = 'requests'" :class="tab === 'requests' ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-4 py-1.5 rounded-full">
            Requests @if($pendingCount)<span class="ml-1 px-1.5 rounded-full bg-accent text-navy-950 text-[11px]">{{ $pendingCount }}</span>@endif
        </button>
        <button type="button" @click="tab = 'balances'" :class="tab === 'balances' ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-4 py-1.5 rounded-full">Balances</button>
        <button type="button" @click="tab = 'holidays'" :class="tab === 'holidays' ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-4 py-1.5 rounded-full">Public holidays {{ $year }}</button>
    </div>

    {{-- Requests --}}
    <div x-show="tab === 'requests'" class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="flex flex-wrap gap-2 mb-3 text-xs font-semibold justify-center sm:justify-start">
                <a href="{{ route('leave.index') }}" class="px-3 py-1 rounded-full {{ ! $status ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">All</a>
                @foreach(['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Declined', 'cancelled' => 'Cancelled'] as $key => $label)
                    <a href="{{ route('leave.index', ['status' => $key]) }}" class="px-3 py-1 rounded-full {{ $status === $key ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $label }}</a>
                @endforeach
            </div>
            <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Leave</th>
                            <th class="px-4 py-3">Dates</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($requests as $req)
                            @php $available = $balances[$req->employee_id][$req->leave_type]['available'] ?? null; @endphp
                            <tr x-data="{ declining: false }">
                                <td class="px-4 py-3">
                                    <a href="{{ route('leave.ledger', $req->employee) }}" class="font-semibold text-slate-900 hover:text-teal-700">{{ $req->employee->full_name }}</a>
                                    @if($req->status === 'pending' && $available !== null)
                                        <div class="text-xs {{ $available < 0 ? 'text-red-600' : 'text-slate-500' }}">{{ rtrim(rtrim(number_format($available + $req->days, 1), '0'), '.') }} days available</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold">{{ $typeNames[$req->leave_type] ?? ucfirst($req->leave_type) }}</div>
                                    <div class="text-slate-500">{{ $req->is_paid ? 'Paid' : 'Unpaid' }}{{ $req->reason ? ' • '.$req->reason : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    {{ $req->start_date->format('d M') }} → {{ $req->end_date->format('d M Y') }}
                                    <strong class="block">{{ rtrim(rtrim(number_format($req->days, 1), '0'), '.') }} {{ $req->days == 1 ? 'day' : 'days' }}{{ $req->half_day ? ' (half)' : '' }}</strong>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                        {{ match($req->status) { 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700', 'cancelled' => 'bg-slate-100 text-slate-500', default => 'bg-amber-100 text-amber-700' } }}">
                                        {{ ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Declined', 'cancelled' => 'Cancelled'][$req->status] ?? ucfirst($req->status) }}
                                    </span>
                                    @if($req->review_note)<div class="text-[11px] text-slate-500 mt-1">{{ $req->review_note }}</div>@endif
                                    @if($req->status === 'pending' && ($overlaps = app(\App\Services\LeaveService::class)->overlappingDepartmentLeave($req))->isNotEmpty())
                                        <div class="mt-1 inline-flex items-center gap-1 rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-800" title="{{ $overlaps->map(fn ($o) => $o->employee?->full_name)->filter()->implode(', ') }}">
                                            {{ $overlaps->count() }} colleague{{ $overlaps->count() > 1 ? 's' : '' }} in {{ $req->employee?->department }} overlap
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @php $chain = $req->status === 'pending' ? app(\App\Services\ApprovalService::class)->pendingFor($req) : null; @endphp
                                    @if($req->status === 'pending' && ! ($chain && app(\App\Services\ApprovalService::class)->canAct(auth()->user(), $chain)))
                                        <div class="text-xs">@include('partials.approval-waiting', ['chain' => $chain])</div>
                                    @elseif($req->status === 'pending')
                                        <form method="POST" action="{{ route('leave.decide', $req) }}" class="inline">@csrf
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Approve</button>
                                        </form>
                                        <button type="button" @click="declining = ! declining" class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Decline</button>
                                        <form x-show="declining" x-cloak method="POST" action="{{ route('leave.decide', $req) }}" class="mt-2 flex gap-1 justify-end">@csrf
                                            <input type="hidden" name="status" value="rejected">
                                            <input name="review_note" placeholder="Reason" class="w-32 rounded border border-slate-300 px-2 py-1 text-xs">
                                            <button class="px-2 py-1 rounded bg-rose-600 text-white text-xs font-semibold">Decline</button>
                                        </form>
                                    @elseif($req->status === 'approved' && $req->start_date->isFuture())
                                        <form method="POST" action="{{ route('leave.cancel', $req) }}" data-confirm="Cancel this leave and return the days?">@csrf
                                            <button class="text-xs font-semibold text-red-600 hover:underline">Cancel</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">{{ $req->reviewer?->name }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-ui.empty-state icon="calendar" title="No leave requests here." compact>Requests staff make in their portal appear here. You can also record leave for someone with the form.</x-ui.empty-state></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Record leave for an employee --}}
        <div class="min-w-0">
            <form method="POST" action="{{ route('leave.record') }}" x-data="leaveDays(@js(\App\Support\LeaveCalendar::holidayListForJs()), @js(\App\Models\WorkSchedule::companyDefault()?->forJs()), @js($employees->mapWithKeys(fn ($e) => [$e->id => $e->schedule()?->forJs((int) $e->schedule_offset)])))" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3 min-w-0 overflow-hidden lg:sticky lg:top-6">
                @csrf
                <h2 class="text-base font-bold text-slate-900">Record leave</h2>
                <select name="employee_id" x-model="employeeId" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Employee">
                    <option value="">Employee…</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <select name="leave_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Leave type">
                    @foreach($types as $type)<option value="{{ $type->code }}" @selected(old('leave_type') === $type->code)>{{ $type->name }}</option>@endforeach
                </select>
                <div class="flex flex-col sm:grid sm:grid-cols-2 gap-3">
                    <div class="min-w-0">
                        <label for="admin-leave-start-date" class="block text-xs font-semibold text-slate-700 mb-1">First day</label>
                        <input id="admin-leave-start-date" type="date" name="start_date" x-model="start" required class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
                    </div>
                    <div class="min-w-0">
                        <label for="admin-leave-end-date" class="block text-xs font-semibold text-slate-700 mb-1">Last day</label>
                        <input id="admin-leave-end-date" type="date" name="end_date" x-model="end" required class="w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700" x-show="start && start === end"><input type="checkbox" name="half_day" value="1" x-model="half"> Half day</label>
                <p class="text-xs text-slate-600" x-show="start && end"><strong class="text-navy" x-text="label()"></strong></p>
                <input name="reason" value="{{ old('reason') }}" placeholder="Reason (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="approve" value="1" checked> Approve now</label>
                <button class="w-full px-4 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save leave</button>
            </form>
        </div>
    </div>

    {{-- Balances --}}
    <div x-show="tab === 'balances'" x-cloak class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Employee</th>
                    @foreach($types as $type)
                        @continue(! $type->hasLimit())
                        <th class="px-4 py-3 text-right">{{ $type->name }}</th>
                    @endforeach
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($employees as $employee)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $employee->full_name }} <span class="text-xs font-normal text-slate-400">{{ $employee->staff_no }}</span></td>
                        @foreach($types as $type)
                            @continue(! $type->hasLimit())
                            @php $row = $balances[$employee->id][$type->code] ?? null; @endphp
                            <td class="px-4 py-3 text-right tabular-nums {{ ($row['balance'] ?? 0) < 0 ? 'text-red-600' : '' }}">
                                {{ $row && $row['balance'] !== null ? rtrim(rtrim(number_format($row['balance'], 1), '0'), '.') : '—' }}
                                @if(($row['pending'] ?? 0) > 0)<div class="text-[11px] text-amber-700">{{ rtrim(rtrim(number_format($row['pending'], 1), '0'), '.') }} waiting</div>@endif
                            </td>
                        @endforeach
                        <td class="px-4 py-3 text-right"><a href="{{ route('leave.ledger', $employee) }}" class="text-xs font-semibold text-teal-700 hover:underline">History →</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="px-4 py-3 text-xs text-slate-500 border-t border-slate-100">Annual leave is earned through payroll each month. Other types show what is left of this year's allowance.</p>
    </div>

    {{-- Holidays --}}
    <div x-show="tab === 'holidays'" x-cloak class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
        @foreach($holidays as $date => $name)
            <div class="px-4 py-2.5 flex justify-between text-sm">
                <span class="text-slate-900">{{ $name }}</span>
                <span class="text-slate-500 tabular-nums">{{ \Carbon\Carbon::parse($date)->format('D d M') }}</span>
            </div>
        @endforeach
    </div>
</div>

@include('partials.leave-days-script')
@endsection
