@extends('layouts.app')
@section('title', 'Payment detail changes — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Payment detail changes</h1>
    <p class="text-sm text-slate-500">New bank or mobile-money details only reach payroll once they are approved, never by the person who asked for the change. <a href="{{ route('settings.approvals.index') }}" class="text-teal-700 hover:underline">Who approves</a></p>
</div>

@error('bank_change')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Waiting for approval ({{ $pending->count() }})</h2>
<div class="space-y-3 mb-8">
    @forelse($pending as $change)
        <div x-data="{ declining: false }" class="bg-white rounded-xl border border-amber-200">
            <div class="p-4 flex flex-col lg:flex-row lg:items-start gap-4">
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-slate-900">{{ $change->employee->full_name }} <span class="text-xs font-normal text-slate-400">{{ $change->employee->staff_no }}</span></div>
                    <div class="text-xs text-slate-500">
                        {{ $change->source === 'portal' ? 'Asked by the employee in the portal' : 'Entered by '.($change->requester?->name ?? 'staff') }}
                        • {{ $change->created_at->format('d M Y, H:i') }}
                    </div>
                    @if($change->reason)<div class="text-xs text-slate-600 mt-1">“{{ $change->reason }}”</div>@endif
                    <table class="mt-3 text-sm w-full max-w-xl">
                        <tr class="text-[11px] uppercase text-slate-400"><th class="text-left font-semibold pb-1"></th><th class="text-left font-semibold pb-1">Now</th><th class="text-left font-semibold pb-1">New</th></tr>
                        @foreach($change->diff() as $row)
                            <tr>
                                <td class="pr-3 py-1 text-xs text-slate-500">{{ $row['label'] }}</td>
                                <td class="pr-3 py-1 text-slate-500 line-through decoration-slate-300">{{ $row['from'] ?? '—' }}</td>
                                <td class="py-1 font-semibold text-slate-900">{{ $row['to'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if($change->source === 'portal')
                        <p class="mt-2 text-xs text-amber-700">Call {{ $change->employee->first_name }} on a number you already have to confirm this request before approving.</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center justify-center lg:justify-end gap-2 text-xs font-semibold">
                    @php $chain = app(\App\Services\ApprovalService::class)->pendingFor($change); @endphp
                    @if($chain && app(\App\Services\ApprovalService::class)->canAct(auth()->user(), $chain))
                        <form method="POST" action="{{ route('bank-changes.approve', $change) }}">@csrf
                            <button class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white">{{ $chain->current_step < $chain->stepCount() ? 'Approve & send on' : 'Approve' }}</button>
                        </form>
                        <button type="button" @click="declining = ! declining" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Decline</button>
                    @else
                        @include('partials.approval-waiting', ['chain' => $chain])
                    @endif
                    @if($chain && $chain->stepCount() > 1)
                        <div class="w-full">@include('partials.approval-tracker', ['approval' => $chain->load('actions.user'), 'class' => 'justify-center lg:justify-end'])</div>
                    @endif
                </div>
            </div>
            <div x-show="declining" x-cloak class="border-t border-slate-100 p-4">
                <form method="POST" action="{{ route('bank-changes.reject', $change) }}" class="flex flex-col sm:flex-row gap-2">@csrf
                    <input name="note" required placeholder="Reason (shown to the employee)" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold">Decline change</button>
                </form>
            </div>
        </div>
    @empty
        <x-ui.card>
            <x-ui.empty-state icon="check" title="Nothing waiting" compact>
                New bank or mobile-money details from staff appear here for approval before they reach payroll.
            </x-ui.empty-state>
        </x-ui.card>
    @endforelse
</div>

@if($recent->isNotEmpty())
    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Recent decisions</h2>
    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr><th class="px-4 py-3">Employee</th><th class="px-4 py-3">Change</th><th class="px-4 py-3">Asked by</th><th class="px-4 py-3">Decision</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($recent as $change)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $change->employee->full_name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            @foreach($change->diff() as $row){{ $row['label'] }}: {{ $row['from'] ?? '—' }} → <strong>{{ $row['to'] ?? '—' }}</strong><br>@endforeach
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $change->source === 'portal' ? 'Employee' : ($change->requester?->name ?? '—') }}</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $change->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ ucfirst($change->status) }}</span>
                            <div class="text-slate-500 mt-1">{{ $change->decider?->name }} • {{ $change->decided_at?->format('d M Y') }}</div>
                            @if($change->decision_note)<div class="text-slate-500">{{ $change->decision_note }}</div>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
