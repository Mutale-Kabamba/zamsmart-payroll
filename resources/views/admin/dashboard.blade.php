@extends('layouts.app')
@section('title', 'Dashboard — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $company->name }}</h1>
        <p class="text-sm text-slate-500">TPIN: {{ $company->tpin }} • Active Statutory Rules: <span class="font-medium text-teal-700">{{ $activeRules?->name }}</span></p>
    </div>
    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
        <a href="{{ route('employees.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">+ Add Employee</a>
        <a href="{{ route('payroll.index') }}" class="px-4 py-2 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700">Run Monthly Payroll</a>
    </div>
</div>

@if(! $company->onboarding_completed_at && auth()->user()->can('manage-settings'))
    <div class="mb-6 rounded-xl border-2 border-accent bg-sky-50/70 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-accent">First-Time Setup</p>
            <h2 class="text-base font-bold text-navy-900 mt-0.5">Set up your employee data fields &amp; document checklist</h2>
            <p class="text-sm text-slate-600 mt-0.5">Pick the exact columns your organization collects (e.g. TS/Employee No, TPIN, NRC, NAPSA) to generate your custom Excel import template.</p>
        </div>
        <a href="{{ route('settings.onboarding.index') }}" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold text-center shrink-0">
            Configure Setup →
        </a>
    </div>
@endif

@if(! empty($todos))
    <div class="mb-6 bg-white rounded-xl border border-slate-200 p-4">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Needs your attention</h2>
        <ul class="space-y-1.5">
            @foreach($todos as $todo)
                <li>
                    <a href="{{ $todo['url'] }}" class="flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-50
                        {{ ['amber' => 'text-amber-800', 'rose' => 'text-rose-700', 'slate' => 'text-slate-700'][$todo['tone']] ?? 'text-slate-700' }}">
                        <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full {{ ['amber' => 'bg-amber-500', 'rose' => 'bg-rose-500', 'slate' => 'bg-slate-400'][$todo['tone']] ?? 'bg-slate-400' }}"></span>{{ $todo['label'] }}</span>
                        <span class="text-xs font-semibold">Open →</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8 text-center sm:text-left">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Employees</div>
        <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $activeEmployees->count() }}</div>
        <div class="mt-1 text-xs text-slate-500">Est. Basic: ZMW {{ number_format($estimatedMonthlyBasic, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latest Net Payroll</div>
        <div class="mt-2 text-2xl font-bold text-teal-700 tabular-nums">
            ZMW {{ number_format($latestRun?->total_net ?? 0, 2) }}
        </div>
        <div class="mt-1 text-xs text-slate-500">{{ $latestRun ? "Period {$latestRun->period} (" . strtoupper($latestRun->status) . ")" : 'No payroll run yet' }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open Smart Alerts</div>
        <div class="mt-2 text-2xl font-bold {{ $openAnomalies > 0 ? 'text-amber-600' : 'text-emerald-600' }} tabular-nums">{{ $openAnomalies }}</div>
        <div class="mt-1 text-xs text-slate-500">Compliance & variance flags</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pending Leave Requests</div>
        <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $pendingLeaves->count() }}</div>
        <div class="mt-1 text-xs text-slate-500"><a href="{{ route('leave.index') }}" class="text-teal-700 hover:underline">Review leave queue →</a></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row items-center sm:justify-between gap-2 mb-4 text-center sm:text-left">
            <h2 class="text-base font-bold text-slate-900">Recent Payroll Runs</h2>
            <a href="{{ route('payroll.index') }}" class="text-sm font-medium text-teal-700 hover:underline">View all</a>
        </div>
        @if($recentRuns->isEmpty())
            <div class="text-center py-8 text-sm text-slate-500">
                No payroll runs yet. Click <strong>Run Monthly Payroll</strong> to generate your first Zambian-compliant payroll.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2">Period</th>
                            <th class="py-2">Status</th>
                            <th class="py-2 text-right">Gross (ZMW)</th>
                            <th class="py-2 text-right">Net (ZMW)</th>
                            <th class="py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentRuns as $run)
                            <tr>
                                <td class="py-3 font-semibold text-slate-900">{{ $run->period }}</td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                        {{ $run->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($run->status === 'approved' ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700') }}">
                                        {{ strtoupper($run->status) }}
                                    </span>
                                </td>
                                <td class="py-3 text-right tabular-nums">{{ number_format($run->total_gross, 2) }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums">{{ number_format($run->total_net, 2) }}</td>
                                <td class="py-3 text-right"><a href="{{ route('payroll.show', $run) }}" class="text-teal-700 font-medium hover:underline">Open →</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 text-center sm:text-left">
        <h2 class="text-base font-bold text-slate-900 mb-3">Quick Start Payroll</h2>
        <p class="text-xs text-slate-500 mb-4">Generates a draft run for all active staff, pulls approved unpaid leave, calculates ZRA PAYE / NAPSA / NHIMA, and scans for anomalies.</p>
        <form method="POST" action="{{ route('payroll.store') }}" class="space-y-3 text-left">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Payroll Month (YYYY-MM)</label>
                <input type="month" name="period" value="{{ now()->format('Y-m') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Date (Optional)</label>
                <input type="date" name="pay_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2.5 text-sm">
                Generate Draft Payroll
            </button>
        </form>
    </div>
</div>
@endsection
