@extends('layouts.app')
@section('title', 'Loans & advances — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Loans &amp; salary advances</h1>
        <p class="text-sm text-slate-500">Approved loans are deducted automatically on every payroll from their start month, and settle themselves at zero.</p>
    </div>
</div>

@error('loan')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<div class="grid gap-3 sm:grid-cols-3 mb-6">
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Awaiting approval</div>
        <div class="text-3xl font-bold {{ ($counts['pending'] ?? 0) ? 'text-amber-600' : 'text-slate-300' }}">{{ $counts['pending'] ?? 0 }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Repaying</div>
        <div class="text-3xl font-bold text-navy">{{ $counts['active'] ?? 0 }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Outstanding balance</div>
        <div class="text-3xl font-bold text-navy">K {{ number_format($outstanding, 2) }}</div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-3">
        <div class="flex flex-wrap gap-2 text-xs font-semibold justify-center sm:justify-start">
            <a href="{{ route('loans.index') }}" class="px-3 py-1.5 rounded-full {{ ! $status ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Open</a>
            @foreach(\App\Models\EmployeeLoan::STATUSES as $key => $label)
                <a href="{{ route('loans.index', ['status' => $key]) }}" class="px-3 py-1.5 rounded-full {{ $status === $key ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </div>

        @forelse($loans as $loan)
            <div x-data="{ open: false }" class="bg-white rounded-xl border border-slate-200">
                <div class="p-4 flex flex-col md:flex-row md:items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ $loan->employee->full_name }}</span>
                            <span class="text-xs text-slate-400">{{ $loan->employee->staff_no }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $loan->statusClasses() }}">{{ $loan->statusLabel() }}</span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $loan->typeLabel() }} • K {{ number_format($loan->principal, 2) }} at K {{ number_format($loan->instalment, 2) }}/month from {{ \Carbon\Carbon::createFromFormat('Y-m', $loan->start_period)->format('M Y') }}
                            @if($loan->requester) • requested by {{ $loan->requester->name }} @endif
                        </div>
                        @if($loan->reason)<div class="text-xs text-slate-600 mt-1">“{{ $loan->reason }}”</div>@endif
                        @if(! $loan->consent_signed)<div class="text-xs text-amber-700 mt-1">⚠ No signed deduction consent on file (Employment Code Act s.68)</div>@endif
                        @if(in_array($loan->status, ['active', 'settled']))
                            <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden max-w-sm">
                                <div class="h-full bg-accent" style="width: {{ $loan->principal > 0 ? round($loan->repaidAmount() / $loan->principal * 100) : 0 }}%"></div>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">K {{ number_format($loan->repaidAmount(), 2) }} repaid • <strong class="text-slate-700">K {{ number_format($loan->balance, 2) }} left</strong>@if($loan->status === 'active') • about {{ $loan->monthsRemaining() }} {{ Str::plural('month', $loan->monthsRemaining()) }}@endif</div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-center md:justify-end gap-2 text-xs font-semibold">
                        @if($loan->status === 'pending')
                            @php $chain = app(\App\Services\ApprovalService::class)->pendingFor($loan); @endphp
                            @if($chain && app(\App\Services\ApprovalService::class)->canAct(auth()->user(), $chain))
                                <form method="POST" action="{{ route('loans.approve', $loan) }}">@csrf
                                    <button class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white">{{ $chain->current_step < $chain->stepCount() ? 'Approve & send on' : 'Approve' }}</button>
                                </form>
                                <button type="button" @click="open = 'reject'" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Decline</button>
                            @else
                                @include('partials.approval-waiting', ['chain' => $chain])
                            @endif
                            @if($chain && $chain->stepCount() > 1)
                                <div class="w-full">@include('partials.approval-tracker', ['approval' => $chain->load('actions.user'), 'class' => 'justify-center md:justify-end'])</div>
                            @endif
                        @endif
                        @if($loan->status === 'active')
                            <button type="button" @click="open = 'payoff'" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Record payment</button>
                        @endif
                        @if($loan->repayments->isNotEmpty())
                            <button type="button" @click="open = open === 'history' ? false : 'history'" class="px-3 py-1.5 rounded-lg text-slate-500 hover:text-navy">History</button>
                        @endif
                        @if(in_array($loan->status, ['pending', 'active']) && $loan->repayments->isEmpty())
                            <form method="POST" action="{{ route('loans.cancel', $loan) }}" data-confirm="Cancel this {{ strtolower($loan->typeLabel()) }}?">@csrf
                                <button class="px-3 py-1.5 rounded-lg text-red-600 hover:bg-red-50">Cancel</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div x-show="open === 'reject'" x-cloak class="border-t border-slate-100 p-4">
                    <form method="POST" action="{{ route('loans.reject', $loan) }}" class="flex flex-col sm:flex-row gap-2">@csrf
                        <input name="note" required placeholder="Reason (shown to the employee)" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold">Decline request</button>
                    </form>
                </div>
                <div x-show="open === 'payoff'" x-cloak class="border-t border-slate-100 p-4">
                    <form method="POST" action="{{ route('loans.payoff', $loan) }}" class="flex flex-col sm:flex-row gap-2">@csrf
                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $loan->balance }}" value="{{ $loan->balance }}" required class="sm:w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Amount paid">
                        <input name="note" placeholder="e.g. Paid in cash, receipt 0042" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Record payment</button>
                    </form>
                </div>
                <div x-show="open === 'history'" x-cloak class="border-t border-slate-100">
                    <table class="w-full text-xs">
                        @foreach($loan->repayments as $repayment)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-4 py-2 text-slate-500">{{ $repayment->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-2">{{ $repayment->typeLabel() }}{{ $repayment->note ? ' — '.$repayment->note : '' }}</td>
                                <td class="px-4 py-2 text-right font-semibold {{ $repayment->amount < 0 ? 'text-amber-700' : '' }}">K {{ number_format($repayment->amount, 2) }}</td>
                                <td class="px-4 py-2 text-right text-slate-500">Balance K {{ number_format($repayment->balance_after, 2) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            </div>
        @empty
            <x-ui.card>
                <x-ui.empty-state icon="payroll" title="No {{ $status ? strtolower(\App\Models\EmployeeLoan::STATUSES[$status]) : 'open' }} loans or advances.">
                    Staff can ask for a salary advance from their portal, or you can record a loan with the form. Approved loans are deducted on each payroll automatically.
                </x-ui.empty-state>
            </x-ui.card>
        @endforelse
    </div>

    {{-- New loan --}}
    <div>
        <form method="POST" action="{{ route('loans.store') }}" x-data="{ principal: {{ (float) old('principal', 0) }}, months: {{ (int) old('months', 1) }} }" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3 lg:sticky lg:top-6">
            @csrf
            <h2 class="text-base font-bold text-slate-900">New loan or advance</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Employee</label>
                <select name="employee_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Choose…</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->full_name }} ({{ $employee->staff_no }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Type</label>
                <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(\App\Models\EmployeeLoan::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Amount (K)</label>
                    <input name="principal" type="number" step="0.01" min="1" required x-model.number="principal" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Over (months)</label>
                    <input name="months" type="number" min="1" max="120" x-model.number="months" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <p class="text-xs text-slate-500" x-show="principal > 0 && months > 0">About <strong class="text-navy" x-text="'K ' + (principal / months).toFixed(2)"></strong> per month.</p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">First deduction</label>
                <input name="start_period" type="month" required value="{{ old('start_period', now()->format('Y-m')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason <span class="font-normal text-slate-400">(optional)</span></label>
                <input name="reason" value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="flex items-start gap-2 text-xs text-slate-700">
                <input type="checkbox" name="consent_signed" value="1" class="mt-0.5" @checked(old('consent_signed'))>
                <span>The employee has signed written consent for these salary deductions (Employment Code Act s.68).</span>
            </label>
            <button class="w-full px-4 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
                Submit
            </button>
        </form>
    </div>
</div>
@endsection
