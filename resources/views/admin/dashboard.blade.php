@extends('layouts.app')
@section('title', 'Dashboard — ZamSmart Payroll')

@section('content')
@php
    $thisMonth = now()->format('Y-m');
    $thisMonthLabel = now()->format('F Y');
    $currentRun = $recentRuns->first(fn ($r) => $r->period === $thisMonth && ! $r->isOffCycle());
    $canRunPayroll = ($employeesWithContracts ?? 0) > 0;
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp

<x-ui.page-header :title="$company->name">
    <p class="mt-1 text-sm text-slate-500">
        {{ $greeting }}, {{ $firstName }} · TPIN {{ $company->tpin }} · Statutory rules: <span class="font-medium text-teal-700">{{ $activeRules?->name }}</span>
    </p>
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('employees.create')">+ Add Employee</x-ui.button>
        <x-ui.button :href="$currentRun ? route('payroll.show', $currentRun) : route('payroll.index')">
            {{ $currentRun && ! $currentRun->isLocked() ? 'Continue '.$thisMonthLabel.' payroll' : 'Run Monthly Payroll' }}
        </x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

@if(! ($setupChecklist['complete'] ?? true) && ! empty($setupChecklist['items']))
    @php
        $pct = (int) round(($setupChecklist['done'] / max(1, $setupChecklist['total'])) * 100);
        $nextIdx = $setupChecklist['next'];
        $nextStep = $nextIdx !== null ? $setupChecklist['items'][$nextIdx] : null;
        $readyToPay = $setupChecklist['required_left'] === 0;
        $setupKey = 'zs_setup_'.$company->id;
        $setupHidden = $readyToPay ? "localStorage.getItem('{$setupKey}_dismissed') === '1'" : 'false';
    @endphp
    <x-ui.card class="mb-6" id="getting-started"
         x-data="{ open: localStorage.getItem('{{ $setupKey }}_open') !== '0', hidden: {{ $setupHidden }} }"
         x-init="$watch('open', v => localStorage.setItem('{{ $setupKey }}_open', v ? '1' : '0'))"
         x-show="! hidden">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">Getting Started</h2>
                    <x-ui.badge :tone="$readyToPay ? 'emerald' : 'slate'">{{ $setupChecklist['done'] }} of {{ $setupChecklist['total'] }} done</x-ui.badge>
                </div>
                <p class="mt-0.5 text-xs text-slate-500">
                    @if($readyToPay)
                        You're ready to pay your staff. The steps left are optional extras.
                    @else
                        About {{ $setupChecklist['minutes_left'] }} minutes left ·
                        {{ $setupChecklist['required_left'] }} {{ \Illuminate\Support\Str::plural('step', $setupChecklist['required_left']) }} needed before your first payroll.
                    @endif
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3 self-start">
                @if($readyToPay)
                    <button type="button" @click="localStorage.setItem('{{ $setupKey }}_dismissed', '1'); hidden = true; window.zsToast?.('Getting Started hidden. Find these settings any time under Settings.', 'info')"
                            class="text-xs font-semibold text-slate-500 hover:text-navy-900">Dismiss</button>
                @endif
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="setup-steps" class="text-xs font-semibold text-slate-600 hover:text-navy-900">
                    <span x-show="open">Hide steps</span>
                    <span x-show="!open" x-cloak>Show steps</span>
                </button>
            </div>
        </div>

        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Setup progress">
            <div class="h-full bg-emerald-600 transition-all duration-300" style="width: {{ $pct }}%;"></div>
        </div>

        <div id="setup-steps" x-show="open" x-cloak>
            @if($nextStep)
                <div class="mt-4 rounded-xl border border-accent/40 bg-accent/5 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-teal-700">
                        Next step · {{ $nextIdx + 1 }} of {{ $setupChecklist['total'] }}
                        <span class="font-semibold normal-case tracking-normal text-slate-500">· about {{ $nextStep['minutes'] }} {{ \Illuminate\Support\Str::plural('minute', $nextStep['minutes']) }}{{ $nextStep['required'] ? '' : ' · optional' }}</span>
                    </p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $nextStep['label'] }}</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ $nextStep['hint'] }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-ui.button size="sm" :href="$nextStep['url']">{{ $nextStep['action'] }} →</x-ui.button>
                        @isset($nextStep['alt'])
                            <x-ui.button variant="secondary" size="sm" :href="$nextStep['alt']['url']">{{ $nextStep['alt']['label'] }}</x-ui.button>
                        @endisset
                    </div>
                </div>
            @endif

            <ol class="mt-3 divide-y divide-slate-100">
                @foreach($setupChecklist['items'] as $idx => $item)
                    @continue($idx === $nextIdx)
                    <li class="flex flex-col gap-2 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-2.5">
                            @if($item['done'])
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700" aria-hidden="true">✓</span><span class="sr-only">Done:</span>
                            @else
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-300 text-[10px] font-bold text-slate-500" aria-hidden="true">{{ $idx + 1 }}</span>
                            @endif
                            <div class="min-w-0">
                                <div class="text-sm {{ $item['done'] ? 'text-slate-400' : 'font-semibold text-slate-900' }}">
                                    {{ $item['label'] }}
                                    @unless($item['done'])
                                        <span class="ml-1.5 text-[10px] font-bold uppercase tracking-wider {{ $item['required'] ? 'text-rose-600' : 'text-slate-400' }}">{{ $item['required'] ? 'Required' : 'Optional' }}</span>
                                    @endunless
                                </div>
                                @unless($item['done'])
                                    <div class="text-xs text-slate-500">{{ $item['hint'] }}</div>
                                @endunless
                            </div>
                        </div>
                        @if($item['done'])
                            <a href="{{ $item['url'] }}" class="shrink-0 text-xs font-semibold text-slate-400 hover:text-navy-900 hover:underline">Review</a>
                        @else
                            <x-ui.button variant="secondary" size="xs" :href="$item['url']" class="shrink-0">{{ $item['action'] }}</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </x-ui.card>
@endif

<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Needs your attention --}}
    <x-ui.card class="lg:col-span-2" title="Needs your attention" :subtitle="empty($todos) ? null : count($todos).' '.\Illuminate\Support\Str::plural('item', count($todos)).' waiting on you'">
        @if(empty($todos))
            <x-ui.empty-state icon="check" title="You're all caught up" compact>
                No approvals, filings or contracts are waiting on you right now.
            </x-ui.empty-state>
        @else
            <ul class="-mx-2 divide-y divide-slate-100">
                @foreach($todos as $todo)
                    @php
                        $dot = ['amber' => 'bg-amber-500', 'rose' => 'bg-rose-500', 'slate' => 'bg-slate-400'][$todo['tone']] ?? 'bg-slate-400';
                        $text = ['amber' => 'text-slate-800', 'rose' => 'text-rose-700', 'slate' => 'text-slate-600'][$todo['tone']] ?? 'text-slate-700';
                    @endphp
                    <li>
                        <a href="{{ $todo['url'] }}" class="group flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent">
                            <span class="flex min-w-0 items-center gap-2.5 {{ $text }}">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                                <span class="min-w-0">{{ $todo['label'] }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-teal-700 group-hover:underline">Open →</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    {{-- This month's payroll --}}
    <x-ui.card :title="$thisMonthLabel.' payroll'">
        @if(! $canRunPayroll)
            <x-ui.alert tone="warning" title="Add staff before running payroll.">
                Draft payroll needs at least one active employee with an active salary contract.
            </x-ui.alert>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-ui.button variant="navy" size="sm" :href="route('employees.create')">+ Add Employee</x-ui.button>
                <x-ui.button variant="secondary" size="sm" :href="route('employees.import.create')">Bulk Import</x-ui.button>
            </div>
        @elseif($currentRun)
            <div class="flex items-center justify-between gap-3">
                <x-ui.badge :status="$currentRun->status" size="md" dot />
                <span class="text-xs text-slate-500">Pay date {{ $currentRun->pay_date->format('d M') }}</span>
            </div>
            <div class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Net pay</div>
            <div class="text-2xl font-bold text-slate-900"><x-ui.money :amount="$currentRun->total_net" /></div>
            <p class="mt-2 text-xs text-slate-500">
                @switch($currentRun->status)
                    @case('paid') Paid and closed. Payslips and returns are on the run page. @break
                    @case('approved') Approved and locked. Send payslips, download the bank file, then mark it paid. @break
                    @default Draft: check inputs and alerts, then send it for approval.
                @endswitch
            </p>
            <x-ui.button :href="route('payroll.show', $currentRun)" :variant="$currentRun->status === 'paid' ? 'secondary' : 'primary'" block class="mt-4">
                {{ $currentRun->status === 'paid' ? 'View run' : 'Open run' }}
            </x-ui.button>
        @else
            <p class="mb-4 text-xs text-slate-500">Generates a draft run for all active staff, pulls approved unpaid leave, calculates ZRA PAYE / NAPSA / NHIMA, and scans for anomalies. Nothing is paid until it's approved.</p>
            <form method="POST" action="{{ route('payroll.store') }}" class="space-y-3">
                @csrf
                <x-ui.input type="month" name="period" label="Payroll month" :value="$thisMonth" required />
                <x-ui.input type="date" name="pay_date" label="Pay date" optional hint="Leave blank to use your company's pay day." />
                <x-ui.button block loading-text="Generating draft…">Generate Draft Payroll</x-ui.button>
            </form>
        @endif
    </x-ui.card>
</div>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-ui.stat label="Active Employees" :value="$activeEmployees->count()" :hint="'Est. basic: ZMW '.number_format($estimatedMonthlyBasic, 2)" :href="route('employees.index')" link-label="View staff" />
    <x-ui.stat label="Latest Net Payroll" tone="teal" :value="'ZMW '.number_format($latestRun?->total_net ?? 0, 2)"
               :hint="$latestRun ? 'Period '.$latestRun->period.' · '.\Illuminate\Support\Str::headline($latestRun->status) : 'No payroll run yet'" />
    <x-ui.stat label="Open Smart Alerts" :tone="$openAnomalies > 0 ? 'amber' : 'emerald'" :value="$openAnomalies" hint="Compliance & variance flags" />
    <x-ui.stat label="Pending Leave Requests" :value="$pendingLeaves->count()" :href="route('leave.index')" link-label="Review leave queue" />
</div>

<x-ui.card title="Recent Payroll Runs" :padding="false">
    <x-slot:actions>
        <a href="{{ route('payroll.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">View all</a>
    </x-slot:actions>
    @if($recentRuns->isEmpty())
        <x-ui.empty-state icon="payroll" title="No payroll runs yet">
            @if($canRunPayroll)
                Use <strong>{{ $thisMonthLabel }} payroll</strong> above to generate your first Zambian-compliant payroll.
            @else
                Add your staff first, then generate your first Zambian-compliant payroll.
            @endif
        </x-ui.empty-state>
    @else
        <x-ui.table bare>
            <x-slot:head>
                <th scope="col" class="px-5 py-2.5">Period</th>
                <th scope="col" class="px-5 py-2.5">Status</th>
                <th scope="col" class="px-5 py-2.5 text-right">Gross (ZMW)</th>
                <th scope="col" class="px-5 py-2.5 text-right">Net (ZMW)</th>
                <th scope="col" class="px-5 py-2.5 text-right"><span class="sr-only">Action</span></th>
            </x-slot:head>
            @foreach($recentRuns as $run)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $run->period }}</td>
                    <td class="px-5 py-3"><x-ui.badge :status="$run->status" dot /></td>
                    <td class="px-5 py-3 text-right tabular-nums">{{ number_format($run->total_gross, 2) }}</td>
                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ number_format($run->total_net, 2) }}</td>
                    <td class="px-5 py-3 text-right"><a href="{{ route('payroll.show', $run) }}" class="font-semibold text-teal-700 hover:underline">Open →</a></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-ui.card>
@endsection
