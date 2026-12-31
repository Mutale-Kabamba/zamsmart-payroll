@extends('layouts.app')
@section('title', "Payroll {$run->period} — ZamSmart Payroll")
@section('hide-crumbs', '1')

@section('content')
<div x-data="payrollDrawer({
        items: @js($drawerItems),
        itemOrder: @js($run->items->pluck('id')->values()->all()),
        components: @js($payComponents),
        locked: @js($run->isLocked()),
        csrf: '{{ csrf_token() }}'
    })"
    @keydown.escape.window="close()"
>
    @php $__periodTitle = rescue(fn () => \Carbon\Carbon::createFromFormat('Y-m', $run->period)->format('F Y'), $run->period, false); @endphp
    <x-ui.page-header :title="'Payroll Run: '.$run->period" :crumbs="[['Payroll', route('payroll.index')], [$__periodTitle]]">
        <x-slot:meta>
            <x-ui.badge :status="$run->status" size="md" dot />
            @if($run->isOffCycle())
                <x-ui.badge tone="sky" size="md">{{ $run->label ?: $run->typeLabel() }} #{{ $run->sequence }}</x-ui.badge>
            @endif
            @if($run->revision > 0)
                <x-ui.badge size="md" title="Reopened {{ $run->revision }} {{ Str::plural('time', $run->revision) }}">Revision {{ $run->revision }}</x-ui.badge>
            @endif
        </x-slot:meta>
        <p class="mt-1 text-sm text-slate-500">Pay date {{ $run->pay_date->format('d M Y') }} · {{ $run->items->count() }} {{ Str::plural('employee', $run->items->count()) }} · Net pay <x-ui.money :amount="$run->total_net" class="font-semibold text-slate-700" /> · Rule set {{ $run->statutoryRuleVersion->name }}</p>
        <p class="mt-1 text-xs text-slate-400">
            @if($run->creator) Prepared by {{ $run->creator->name }} @endif
            @if($run->lastEditor && $run->last_edited_at) • last changed by {{ $run->lastEditor->name }} {{ $run->last_edited_at->diffForHumans() }} @endif
            @if($run->approver) • approved by {{ $run->approver->name }} {{ $run->approved_at?->format('d M Y H:i') }} @endif
        </p>
        <x-slot:actions>
            @include('admin.payroll._actions')
        </x-slot:actions>
    </x-ui.page-header>

    @include('admin.payroll._stepper')
    @include('admin.payroll._insights')

    @if($run->exchange_rate || $run->items->contains(fn ($i) => ($i->currency ?? 'ZMW') !== 'ZMW'))
        <div class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-3 text-sm text-center sm:text-left">
            <div class="flex-1 text-slate-600">
                <strong class="text-slate-800">USD contracts</strong> — {{ $run->items->where('currency', 'USD')->count() }} paid in kwacha at
                <strong class="text-slate-900">K {{ number_format((float) $run->exchange_rate, 4) }}</strong> per USD. Tax and NAPSA are on the kwacha amounts.
            </div>
            @if(! $run->isLocked())
                @can('prepare-payroll')
                    <form method="POST" action="{{ route('payroll.exchange-rate', $run) }}" class="flex items-center justify-center gap-2">
                        @csrf
                        <input type="number" name="exchange_rate" step="0.0001" min="0.01" required value="{{ $run->exchange_rate }}" aria-label="Kwacha per USD" class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <button class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Change rate</button>
                    </form>
                @endcan
            @endif
        </div>
        @error('exchange_rate')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
    @endif

    @if(! $run->isLocked() && ! $run->isOffCycle() && auth()->user()->can('use-attendance') && auth()->user()->can('prepare-payroll'))
        <form method="POST" action="{{ route('payroll.attendance.pull', $run) }}" class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-3 text-center sm:text-left"
              data-confirm="Replace overtime hours and unpaid days with the figures from attendance?">
            @csrf
            <div class="flex-1 text-sm text-slate-600"><strong class="text-slate-800">Attendance</strong> — fill overtime, missed rostered shifts (as unpaid days, on top of unpaid leave) and night allowance from clock-ins for {{ $run->period }}. Review the result before approving.</div>
            <button class="px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Pull attendance</button>
        </form>
        @error('attendance')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
    @endif

    @foreach(['reopen', 'delete', 'back_pay'] as $errorKey)
        @error($errorKey)<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
    @endforeach

    @if($run->status === 'approved')
        @can('approve-payroll')
            <div x-data="{ open: {{ $errors->has('reason') ? 'true' : 'false' }} }" @open-reopen.window="open = true" x-show="open" x-cloak class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
                <form method="POST" action="{{ route('payroll.reopen', $run) }}" class="space-y-3">
                    @csrf
                    <div class="text-sm text-amber-900">
                        <strong>Reopen {{ $run->displayName() }}?</strong> The approved version is kept in the history. Leave days added by this run and loan repayments are reversed,
                        and the payslips' verification codes stop working until you approve again. Payslips already sent to staff will be replaced.
                    </div>
                    <textarea name="reason" required minlength="5" rows="2" placeholder="Why it needs correcting (kept in the audit trail)" class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm">{{ old('reason') }}</textarea>
                    @error('reason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div class="flex gap-2">
                        <button class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold">Reopen payroll</button>
                        <button type="button" @click="open = false" class="px-4 py-2 rounded-lg text-sm text-amber-900">Cancel</button>
                    </div>
                </form>
            </div>
        @endcan
    @endif

    @if($run->revisions->isNotEmpty())
        <details class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
            <summary class="cursor-pointer font-semibold text-slate-700">History: reopened {{ $run->revisions->count() }} {{ Str::plural('time', $run->revisions->count()) }}</summary>
            <ul class="mt-3 space-y-2 text-xs text-slate-600">
                @foreach($run->revisions as $revision)
                    <li>
                        <strong>Revision {{ $revision->revision }}</strong> • {{ $revision->created_at->format('d M Y H:i') }} by {{ $revision->reopener?->name ?? '—' }}:
                        “{{ $revision->reason }}” — net pay was K {{ number_format($revision->totals['total_net'] ?? 0, 2) }}, PAYE K {{ number_format($revision->totals['total_paye'] ?? 0, 2) }}
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    @if(! $run->isLocked() && ! $run->isOffCycle())
        @can('prepare-payroll')
            <details class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm" x-data="{ itemId: '' }">
                <summary class="cursor-pointer font-semibold text-slate-700">Back pay for a salary increase</summary>
                <p class="mt-2 text-xs text-slate-500">Update the salary on the employee's contract first. ZamSmart compares the new basic with what each approved payslip since the effective month paid (allowing for unpaid days) and adds the difference as a taxable "Salary arrears" line.</p>
                <form method="POST" :action="'{{ url('payroll-items') }}/' + itemId + '/back-pay'" class="mt-3 flex flex-col sm:flex-row gap-2">
                    @csrf
                    <select x-model="itemId" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Employee">
                        <option value="">Employee…</option>
                        @foreach($run->items as $runItem)
                            <option value="{{ $runItem->id }}">{{ $runItem->employee->full_name }} ({{ $runItem->employee->staff_no }})</option>
                        @endforeach
                    </select>
                    <input type="month" name="effective_period" required max="{{ \Carbon\Carbon::createFromFormat('Y-m', $run->period)->subMonthNoOverflow()->format('Y-m') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Increase effective from">
                    <button :disabled="! itemId" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold disabled:opacity-50">Add back pay</button>
                </form>
            </details>
        @endcan
    @endif

    @if($approval && ($approval->isPending() || $run->isLocked()))
        <div class="mb-4 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Approval</div>
            @include('partials.approval-tracker', ['approval' => $approval])
        </div>
    @endif

    @if($approvalBlock)
        @php $blockedStep = $approval?->currentStep() ?? ($approvalPreview['steps'][0] ?? null); @endphp
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 text-center sm:text-left">
            <strong>Waiting for a second {{ ($blockedStep['approver'] ?? 'admin') === 'admin' ? 'admin' : 'approver' }}.</strong> {{ $approvalBlock }}
        </div>
    @endif

    @if($emailProgress)
        <div x-data="emailProgress(@js($emailProgress), @js(route('payroll.email-status', $run)))" x-init="start()"
             class="mb-4 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="font-semibold text-slate-800" x-text="p.finished ? 'Payslip emails finished' : 'Emailing payslips…'"></span>
                <span class="text-xs text-slate-500"><span x-text="p.sent"></span> sent • <span x-text="p.failed" :class="p.failed ? 'text-red-600 font-semibold' : ''"></span> failed • <span x-text="p.total"></span> total</span>
            </div>
            <div class="mt-2 h-2 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full bg-accent transition-all duration-500" :style="'width:' + (p.total ? Math.round(p.processed / p.total * 100) : 0) + '%'"></div>
            </div>
            <p x-show="p.failed > 0 && p.finished" class="mt-2 text-xs text-red-600">Some emails failed — usually a missing or wrong address. Check the employee's email and use the row's Email button to resend.</p>
        </div>
        <script>
            function emailProgress(initial, url) {
                return {
                    p: initial,
                    start() {
                        if (this.p.finished) return;
                        const timer = setInterval(async () => {
                            const res = await fetch(url, { headers: { Accept: 'application/json' } });
                            if (res.ok) this.p = await res.json();
                            if (!res.ok || this.p.finished) clearInterval(timer);
                        }, 3000);
                    },
                };
            }
        </script>
    @endif

    {{-- Totals KPI Strip --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6 text-center sm:text-left">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-slate-500"><x-ui.term term="gross">Total Gross</x-ui.term></div>
            <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_gross, 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-slate-500"><x-ui.term term="paye">ZRA PAYE</x-ui.term></div>
            <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_paye, 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-slate-500"><x-ui.term term="napsa">NAPSA (10%)</x-ui.term></div>
            <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_napsa_employee + $run->total_napsa_employer, 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-slate-500"><x-ui.term term="nhima" align="right">NHIMA (2%)</x-ui.term></div>
            <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_nhima_employee + $run->total_nhima_employer, 2) }}</div>
        </div>
        <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-teal-700"><x-ui.term term="net">Total Net Pay</x-ui.term></div>
            <div class="text-lg font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($run->total_net, 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-[11px] uppercase font-semibold text-slate-500">Employer Cost</div>
            <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_employer_cost, 2) }}</div>
        </div>
    </div>

    @if(!$run->isLocked())
        @can('prepare-payroll')
        <div class="bg-white rounded-xl border border-slate-200 p-4 mb-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="text-sm text-center md:text-left">
                <span class="font-semibold text-slate-800">Month-end inputs from a spreadsheet</span>
                <span class="block text-xs text-slate-500">Overtime, unpaid days, bonuses, commission, advances… for everyone at once. Blank cells change nothing.</span>
                @error('inputs')<span class="block mt-1 text-xs text-red-600">{{ $message }}</span>@enderror
            </div>
            <div class="flex flex-wrap items-center justify-center md:justify-end gap-2 text-xs font-semibold">
                <a href="{{ route('payroll.inputs.template', $run) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ Inputs sheet for {{ $run->period }}</a>
                <form method="POST" action="{{ route('payroll.inputs.import', $run) }}" enctype="multipart/form-data" x-data class="inline-flex">
                    @csrf
                    <label class="px-3 py-1.5 rounded-lg bg-navy hover:bg-navy-800 text-white cursor-pointer">
                        ↑ Upload filled sheet
                        <input type="file" name="file" accept=".xlsx,.csv" class="sr-only" @change="$el.form.submit()">
                    </label>
                </form>
            </div>
        </div>
        @endcan
    @endif

    @if($payouts)
        @include('admin.payroll._payouts')
    @endif

    {{-- Exports: statutory returns, payment files and reports, as Excel or CSV --}}
    <div id="exports" x-data="{ format: 'xlsx' }" class="bg-white rounded-xl border border-slate-200 p-4 mb-6 scroll-mt-24">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
            <div class="text-sm font-semibold text-slate-800 text-center sm:text-left">Exports &amp; returns
                <span class="block text-xs font-normal text-slate-500">Excel keeps NRC, SSN, TPIN and account numbers as text, so they upload to the portals unchanged.</span>
            </div>
            <div class="inline-flex self-center sm:self-auto rounded-lg bg-slate-100 p-1 text-xs font-bold">
                <button type="button" @click="format = 'xlsx'" :class="format === 'xlsx' ? 'bg-white  text-navy' : 'text-slate-500'" class="px-3 py-1 rounded-md">Excel (.xlsx)</button>
                <button type="button" @click="format = 'csv'" :class="format === 'csv' ? 'bg-white  text-navy' : 'text-slate-500'" class="px-3 py-1 rounded-md">CSV</button>
            </div>
        </div>
        <div class="grid gap-3 md:grid-cols-3">
            @foreach(\App\Services\Payroll\StatutoryExportService::TYPES as $group => $types)
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5 text-center md:text-left">{{ $group }}</div>
                    <div class="flex flex-wrap justify-center md:justify-start gap-2 text-xs font-semibold">
                        @foreach($types as $type => $label)
                            <a :href="'{{ route('payroll.export', [$run, $type]) }}?format=' + format"
                               class="px-3 py-1.5 rounded-lg {{ $type === 'bank-batch' ? 'bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200' : 'bg-slate-100 hover:bg-slate-200 text-slate-800' }}">↓ {{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 text-center md:text-left">Accounting, Liabilities &amp; Portal Packs</div>
            <div class="flex flex-wrap justify-center md:justify-start gap-2 text-xs font-semibold">
                <a href="{{ route('accounting.journal.export', [$run, 'payroll']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ Payroll Journal CSV</a>
                <a href="{{ route('accounting.journal.export', [$run, 'bank']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ Bank Journal CSV</a>
                <a href="{{ route('accounting.approval-pack', $run) }}" class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200">↓ Approval Pack PDF</a>
                <a href="{{ route('accounting.liabilities', $run) }}" class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200">Liability Schedules</a>
                <a href="{{ route('accounting.reconciliation', $run) }}" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200">Reconciliation</a>
                <a href="{{ route('accounting.remittance', $run) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ Remittance CSV</a>
                <a href="{{ route('accounting.payslips-zip', $run) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ All Payslips ZIP</a>
                <a href="{{ route('accounting.portal-return', [$run, 'napsa-portal', 'headers' => 0]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200">↓ NAPSA Portal CSV</a>
                <a href="{{ route('accounting.portal-return', [$run, 'nhima-portal', 'headers' => 0]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200">↓ NHIMA Portal CSV</a>
                <a href="{{ route('accounting.portal-return', [$run, 'zra-paye-portal', 'headers' => 1]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200">↓ ZRA PAYE Portal CSV</a>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 text-center md:text-left">Upload CSV returns directly to ZRA / NAPSA / NHIMA — <strong>do not open &amp; re-save in Excel</strong>, which strips leading zeros.</p>
        </div>
    </div>

    {{-- Smart Compliance & Anomaly Alerts --}}
    @if($run->anomalyFlags->isNotEmpty())
    <div id="alerts" class="scroll-mt-24"></div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
        <h2 class="text-base font-bold text-slate-900 mb-3">Smart Compliance & Anomaly Checks ({{ $run->anomalyFlags->whereNull('resolved_at')->count() }} open)</h2>
        <div class="space-y-3">
            @foreach($run->anomalyFlags as $flag)
                <div class="p-3.5 rounded-lg border {{ $flag->resolved_at ? 'bg-slate-50 border-slate-200 opacity-75' : ($flag->severity === 'blocker' ? 'bg-rose-50 border-rose-200' : ($flag->severity === 'warning' ? 'bg-amber-50 border-amber-200' : 'bg-sky-50 border-sky-200')) }}">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    {{ $flag->severity === 'blocker' ? 'bg-rose-600 text-white' : ($flag->severity === 'warning' ? 'bg-amber-600 text-white' : 'bg-sky-600 text-white') }}">
                                    {{ $flag->severity }}
                                </span>
                                <span class="font-semibold text-sm text-slate-900">{{ $flag->title }}</span>
                                @if($flag->resolved_at)
                                    <span class="text-xs text-emerald-700 font-semibold">✓ Resolved</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-700 mt-1">{{ $flag->message }}</p>
                            @if($flag->resolution_note)
                                <p class="text-xs text-slate-500 mt-1 italic">Note: "{{ $flag->resolution_note }}"</p>
                            @endif
                        </div>

                        @if(!$flag->resolved_at)
                            <form method="POST" action="{{ route('anomalies.resolve', $flag) }}" class="flex items-center gap-2 shrink-0">
                                @csrf
                                <input name="resolution_note" placeholder="Audit resolution note..." required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs w-52">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900">Resolve</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Payroll Register --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
            <div class="text-xs font-semibold text-slate-600">
                Payroll Register ({{ $run->items->count() }} employees)
                @if(!$run->isLocked())
                    <span class="font-normal text-slate-500 ml-1">• Click <strong>Adjust</strong> on any employee to edit earnings, deductions, overtime, or unpaid leave.</span>
                @endif
            </div>
        </div>
        <table id="employees" class="w-full text-xs text-left scroll-mt-24">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-3 py-3 text-right">Basic</th>
                    <th class="px-3 py-3 text-right">Allowances / OT / Bonus</th>
                    <th class="px-3 py-3 text-right">Gross</th>
                    <th class="px-3 py-3 text-right">PAYE</th>
                    <th class="px-3 py-3 text-right">NAPSA (5%)</th>
                    <th class="px-3 py-3 text-right">NHIMA (1%)</th>
                    <th class="px-3 py-3 text-right">Other Ded.</th>
                    <th class="px-3 py-3 text-right">Net Pay</th>
                    <th class="px-4 py-3 text-right">Actions & Dispatch</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($run->items as $item)
                    @php
                        $earningCount = $item->lines->where('category', 'earning')->count();
                        $deductionCount = $item->lines->where('category', 'deduction')->count();
                        $oneOffCount = $item->lines->where('source', 'one_off')->count();
                        $totalOtHours = $item->overtime_normal_hours + $item->overtime_holiday_hours;
                    @endphp
                    <tr id="item-{{ $item->id }}" class="hover:bg-slate-50/70 target:bg-amber-50 scroll-mt-24">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900 text-sm">{{ $item->employee->full_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $item->employee->staff_no }} • {{ $item->employee->job_title }}</div>
                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                @if($item->gratuity_accrual > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-medium">Gratuity: K {{ number_format($item->gratuity_accrual, 0) }}</span>
                                @endif
                                @if($item->unpaid_leave_days > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] font-medium">{{ $item->unpaid_leave_days }}d unpaid</span>
                                @endif
                                @if($totalOtHours > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 text-[10px] font-medium">OT {{ $totalOtHours }}h</span>
                                @endif
                                @if($earningCount > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-medium">+{{ $earningCount }} {{ Str::plural('earning', $earningCount) }}</span>
                                @endif
                                @if($deductionCount > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-medium">-{{ $deductionCount }} {{ Str::plural('deduction', $deductionCount) }}</span>
                                @endif
                                @if($oneOffCount > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 text-[10px] font-medium">{{ $oneOffCount }} one-off</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->basic_salary, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">
                            {{ number_format($item->housing_allowance + $item->transport_allowance + $item->other_taxable_allowances + $item->non_taxable_allowances + $item->overtime_pay + $item->bonus, 2) }}
                        </td>
                        <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($item->gross_pay, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-rose-700">{{ number_format($item->paye, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->napsa_employee, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->nhima_employee, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->voluntary_deductions_total, 2) }}</td>
                        <td class="px-3 py-3 text-right font-bold text-teal-700 text-sm tabular-nums">{{ number_format($item->net_pay, 2) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <button type="button"
                                @click="open({{ $item->id }})"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded {{ $run->isLocked() ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-teal-600 hover:bg-teal-700 text-white' }} font-semibold">
                                {{ $run->isLocked() ? 'Breakdown' : 'Adjust' }}
                            </button>
                            <a href="{{ route('payslips.download', $item) }}" class="inline-block px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold">PDF</a>
                            <form method="POST" action="{{ route('payroll.items.email', $item) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold">Email</button>
                            </form>
                            @if(!empty($whatsappLinks[$item->id]))
                                <button type="button"
                                    @click="$dispatch('wa-send', { url: @js(route('payroll.items.whatsapp', $item)), name: @js($item->employee->full_name), phone: @js((string) $item->employee->whatsapp_phone) })"
                                    class="inline-block px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold">WhatsApp</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Bottom Action Bar (mirrors top actions for convenience after reviewing the run) --}}
    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="text-center lg:text-left">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $run->displayName() }} • {{ strtoupper($run->status) }}</p>
            <p class="text-sm font-semibold text-slate-800 tabular-nums">Net Pay: K {{ number_format($run->total_net, 2) }} · Total Employer Cost: K {{ number_format($run->total_employer_cost, 2) }}</p>
        </div>
        @include('admin.payroll._actions')
    </div>

    {{-- Centered Employee Adjustment Modal --}}
    <div x-show="isOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6" aria-modal="true" role="dialog">
        {{-- Backdrop --}}
        <div x-show="isOpen"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @click="close()"
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>

        <div x-show="isOpen"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="relative z-10 w-full max-w-3xl max-h-[90vh] bg-white rounded-2xl  flex flex-col overflow-hidden border border-slate-200">

                {{-- Drawer Header --}}
                <div class="px-5 sm:px-6 py-4 border-b border-slate-200 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-xl bg-navy-900 text-white font-bold text-xs flex items-center justify-center shrink-0"
                             x-text="(activeItem?.employee_name || 'E').split(' ').map(w => w[0]).slice(0,2).join('').toUpperCase()"></div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base sm:text-lg font-bold text-slate-900 truncate" x-text="activeItem?.employee_name"></h2>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-mono font-semibold" x-text="activeItem?.staff_no"></span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 truncate">
                                <span x-text="activeItem?.job_title"></span>
                                · Basic <strong class="text-slate-800" x-text="'K ' + fmt(activeItem?.contract_basic)"></strong>
                                · Hourly <span x-text="'K ' + fmt(activeItem?.hourly_rate)"></span>/h
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-center sm:justify-end gap-1.5 shrink-0">
                        <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden bg-white">
                            <button type="button" @click="navigate(-1)" :disabled="!canPrev()" class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 border-r border-slate-200" title="Previous Employee">← Prev</button>
                            <button type="button" @click="navigate(1)" :disabled="!canNext()" class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40" title="Next Employee">Next →</button>
                        </div>
                        <button type="button" @click="close()" class="ml-1 inline-flex items-center justify-center h-8 w-8 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-sm leading-none" aria-label="Close">✕</button>
                    </div>
                </div>

                {{-- Drawer Body --}}
                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-5 space-y-5 bg-slate-50/40" style="scrollbar-width: thin;">
                    {{-- Error Banner --}}
                    <template x-if="errorMessage">
                        <div class="rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-3.5 py-2.5 text-xs font-medium" x-text="errorMessage"></div>
                    </template>

                    {{-- Live Compliance Warnings --}}
                    <template x-if="preview.warnings && preview.warnings.length > 0">
                        <div class="space-y-2">
                            <template x-for="(w, idx) in preview.warnings" :key="idx">
                                <div class="px-3.5 py-2.5 rounded-lg border text-xs flex items-start gap-2"
                                    :class="w.severity === 'blocker' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-800'">
                                    <span class="font-bold uppercase text-[10px] px-1.5 py-0.5 rounded shrink-0"
                                        :class="w.severity === 'blocker' ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white'"
                                        x-text="w.severity"></span>
                                    <span x-text="w.message"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Section 1: Time & Attendance --}}
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700">1. Time, Unpaid Leave & Overtime</h3>
                            <span class="text-[11px] text-slate-500">
                                Effective Basic: <strong class="text-slate-800 tabular-nums" x-text="'K ' + fmt(preview.basic_salary)"></strong>
                                • OT Pay: <strong class="text-teal-700 tabular-nums" x-text="'K ' + fmt(preview.overtime_pay)"></strong>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Unpaid Leave (days)</label>
                                <input type="number" step="0.5" min="0" max="31"
                                    x-model.number="form.unpaid_leave_days"
                                    @input="schedulePreview()"
                                    :disabled="locked"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums disabled:bg-slate-100">
                                <div class="text-[10px] text-slate-400 mt-1" x-text="'Out of ' + form.working_days_in_month + ' working days'"></div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">OT Normal (1.5x hrs)</label>
                                <input type="number" step="0.5" min="0" max="200"
                                    x-model.number="form.overtime_normal_hours"
                                    @input="schedulePreview()"
                                    :disabled="locked"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums disabled:bg-slate-100">
                                <div class="text-[10px] text-slate-500 mt-1 tabular-nums" x-text="'≈ K ' + fmt((form.overtime_normal_hours || 0) * (activeItem?.hourly_rate || 0) * (activeItem?.ot_normal_mult || 1.5))"></div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">OT Holiday (2.0x hrs)</label>
                                <input type="number" step="0.5" min="0" max="200"
                                    x-model.number="form.overtime_holiday_hours"
                                    @input="schedulePreview()"
                                    :disabled="locked"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums disabled:bg-slate-100">
                                <div class="text-[10px] text-slate-500 mt-1 tabular-nums" x-text="'≈ K ' + fmt((form.overtime_holiday_hours || 0) * (activeItem?.hourly_rate || 0) * (activeItem?.ot_holiday_mult || 2.0))"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Section 2: Dynamic Earnings --}}
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700">2. Allowances, Bonuses & Other Earnings</h3>
                                <p class="text-[11px] text-slate-500">Taxable items increase ZRA PAYE; non-taxable reimbursements are exempt.</p>
                            </div>
                            <template x-if="!locked">
                                <div class="flex items-center gap-1.5">
                                    <select x-model="selectedEarningComponentId" @change="addComponentLine('earning')"
                                        class="rounded-lg border border-teal-300 bg-teal-50 text-teal-800 text-xs font-semibold px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-teal-500">
                                        <option value="">+ Add Earning...</option>
                                        <template x-for="comp in earningComponents()" :key="comp.id">
                                            <option :value="comp.id" x-text="comp.name + (comp.is_taxable ? '' : ' (Non-Taxable)')"></option>
                                        </template>
                                        <option value="__custom__">+ Custom Earning...</option>
                                    </select>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-2.5">
                            <template x-if="earningLines().length === 0">
                                <div class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400">
                                    No additional earnings for this period. Use "+ Add Earning..." above to add allowances, bonuses, or reimbursements.
                                </div>
                            </template>

                            <template x-for="(line, idx) in form.lines" :key="line._uid">
                                <div x-show="line.category === 'earning'" class="rounded-xl border border-slate-200 bg-white p-3.5 ">
                                    <div class="flex items-start justify-between gap-2 mb-2.5">
                                        <div class="flex-1 flex items-center gap-2 min-w-0">
                                            <input type="text" x-model="line.name" @input="schedulePreview()" :disabled="locked" placeholder="Earning name"
                                                class="flex-1 min-w-0 rounded-md border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-900 focus:border-teal-500 focus:outline-none disabled:bg-slate-50">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold shrink-0"
                                                :class="line.source === 'contract' ? 'bg-sky-50 text-sky-700' : 'bg-violet-50 text-violet-700'"
                                                x-text="line.source === 'contract' ? 'Contract' : 'One-off'"></span>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-sm font-bold text-slate-900 tabular-nums" x-text="'K ' + fmt(lineComputedAmount(line))"></span>
                                            <template x-if="!locked">
                                                <button type="button" @click="removeLine(idx)" class="text-slate-400 hover:text-rose-600 p-1 rounded" title="Remove">✕</button>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-5">
                                            <select x-model="line.calculation_type" @change="schedulePreview()" :disabled="locked"
                                                class="w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-xs text-slate-700 disabled:bg-slate-100">
                                                <option value="fixed">Fixed Amount (ZMW)</option>
                                                <option value="percentage_basic">% of Basic Salary</option>
                                                <option value="rate_x_qty">Rate × Quantity</option>
                                            </select>
                                        </div>
                                        <template x-if="line.calculation_type === 'rate_x_qty'">
                                            <div class="col-span-7 flex items-center gap-1.5">
                                                <input type="number" step="0.01" min="0" x-model.number="line.rate" @input="schedulePreview()" :disabled="locked" placeholder="Rate"
                                                    class="w-1/2 rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                                <span class="text-slate-400 text-xs">×</span>
                                                <input type="number" step="0.5" min="0" x-model.number="line.quantity" @input="schedulePreview()" :disabled="locked" placeholder="Qty"
                                                    class="w-1/2 rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                            </div>
                                        </template>
                                        <template x-if="line.calculation_type !== 'rate_x_qty'">
                                            <div class="col-span-7 flex items-center gap-1.5">
                                                <input type="number" step="0.01" min="0" x-model.number="line.rate" @input="schedulePreview()" :disabled="locked"
                                                    class="w-full rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                                <span class="text-[11px] font-semibold text-slate-500 shrink-0" x-text="line.calculation_type === 'percentage_basic' ? '%' : 'ZMW'"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2.5 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" x-model="line.is_taxable" @change="schedulePreview()" :disabled="locked" class="rounded border-slate-300 text-teal-600">
                                            <span>Taxable (PAYE)</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" x-model="line.is_pro_rata" @change="schedulePreview()" :disabled="locked" class="rounded border-slate-300 text-teal-600">
                                            <span>Pro-rata on unpaid leave</span>
                                        </label>
                                        <template x-if="!locked">
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer ml-auto text-teal-700 font-medium">
                                                <input type="checkbox" x-model="line.save_to_contract" class="rounded border-teal-400 text-teal-600">
                                                <span>Also save to contract</span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Section 3: Statutory & Voluntary Deductions --}}
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700">3. Deductions</h3>
                                <p class="text-[11px] text-slate-500">
                                    Voluntary ratio:
                                    <strong :class="(preview.voluntary_ratio || 0) > 35 ? 'text-rose-600' : 'text-emerald-700'" x-text="(preview.voluntary_ratio || 0) + '% of gross'"></strong>
                                    (ECA s.68 requires written consent)
                                </p>
                            </div>
                            <template x-if="!locked">
                                <div class="flex items-center gap-1.5">
                                    <select x-model="selectedDeductionComponentId" @change="addComponentLine('deduction')"
                                        class="rounded-lg border border-rose-300 bg-rose-50 text-rose-800 text-xs font-semibold px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-rose-500">
                                        <option value="">+ Add Deduction...</option>
                                        <template x-for="comp in deductionComponents()" :key="comp.id">
                                            <option :value="comp.id" x-text="comp.name"></option>
                                        </template>
                                        <option value="__custom__">+ Custom Deduction...</option>
                                    </select>
                                </div>
                            </template>
                        </div>

                        {{-- Auto-calculated Statutory Strip --}}
                        <div class="grid grid-cols-3 gap-2 mb-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div>
                                <div class="text-[10px] uppercase font-semibold text-slate-500">ZRA PAYE</div>
                                <div class="font-bold text-rose-700 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.paye)"></div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase font-semibold text-slate-500">NAPSA (5%)</div>
                                <div class="font-bold text-slate-800 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.napsa_employee)"></div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase font-semibold text-slate-500">NHIMA (1%)</div>
                                <div class="font-bold text-slate-800 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.nhima_employee)"></div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <template x-if="deductionLines().length === 0">
                                <div class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400">
                                    No voluntary deductions for this period. Use "+ Add Deduction..." above to add advances, loans, SACCOS, or union dues.
                                </div>
                            </template>

                            <template x-for="(line, idx) in form.lines" :key="line._uid">
                                <div x-show="line.category === 'deduction'" class="rounded-xl border p-3.5 "
                                    :class="!line.consent_signed ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200 bg-white'">
                                    <div class="flex items-start justify-between gap-2 mb-2.5">
                                        <div class="flex-1 flex items-center gap-2 min-w-0">
                                            <input type="text" x-model="line.name" @input="schedulePreview()" :disabled="locked" placeholder="Deduction name"
                                                class="flex-1 min-w-0 rounded-md border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-900 focus:border-teal-500 focus:outline-none disabled:bg-slate-50">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold shrink-0"
                                                :class="line.source === 'contract' ? 'bg-sky-50 text-sky-700' : 'bg-violet-50 text-violet-700'"
                                                x-text="line.source === 'contract' ? 'Contract' : 'One-off'"></span>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="text-sm font-bold text-rose-700 tabular-nums" x-text="'- K ' + fmt(lineComputedAmount(line))"></span>
                                            <template x-if="!locked">
                                                <button type="button" @click="removeLine(idx)" class="text-slate-400 hover:text-rose-600 p-1 rounded" title="Remove">✕</button>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-5">
                                            <select x-model="line.calculation_type" @change="schedulePreview()" :disabled="locked"
                                                class="w-full rounded-md border border-slate-300 bg-white px-2 py-1 text-xs text-slate-700 disabled:bg-slate-100">
                                                <option value="fixed">Fixed Amount (ZMW)</option>
                                                <option value="percentage_basic">% of Basic Salary</option>
                                                <option value="percentage_gross">% of Gross Pay</option>
                                                <option value="rate_x_qty">Rate × Quantity</option>
                                            </select>
                                        </div>
                                        <template x-if="line.calculation_type === 'rate_x_qty'">
                                            <div class="col-span-7 flex items-center gap-1.5">
                                                <input type="number" step="0.01" min="0" x-model.number="line.rate" @input="schedulePreview()" :disabled="locked" placeholder="Rate"
                                                    class="w-1/2 rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                                <span class="text-slate-400 text-xs">×</span>
                                                <input type="number" step="0.5" min="0" x-model.number="line.quantity" @input="schedulePreview()" :disabled="locked" placeholder="Qty"
                                                    class="w-1/2 rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                            </div>
                                        </template>
                                        <template x-if="line.calculation_type !== 'rate_x_qty'">
                                            <div class="col-span-7 flex items-center gap-1.5">
                                                <input type="number" step="0.01" min="0" x-model.number="line.rate" @input="schedulePreview()" :disabled="locked"
                                                    class="w-full rounded-md border border-slate-300 px-2 py-1 text-xs tabular-nums disabled:bg-slate-100">
                                                <span class="text-[11px] font-semibold text-slate-500 shrink-0" x-text="line.calculation_type.startsWith('percentage_') ? '%' : 'ZMW'"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2.5 pt-2 border-t border-slate-100 text-[11px]">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer" :class="!line.consent_signed ? 'text-amber-800 font-semibold' : 'text-slate-600'">
                                            <input type="checkbox" x-model="line.consent_signed" @change="schedulePreview()" :disabled="locked" class="rounded border-slate-300 text-teal-600">
                                            <span>ECA s.68 written consent on file</span>
                                        </label>
                                        <template x-if="!locked">
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer ml-auto text-teal-700 font-medium">
                                                <input type="checkbox" x-model="line.save_to_contract" class="rounded border-teal-400 text-teal-600">
                                                <span>Also save to contract</span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Sticky Live Summary Footer --}}
                <div class="border-t border-slate-200 bg-white px-5 sm:px-6 py-4 shrink-0">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-3">
                        <div class="bg-slate-50 rounded-xl border border-slate-200 px-3 py-2">
                            <div class="text-[10px] uppercase font-semibold tracking-wide text-slate-500">Gross</div>
                            <div class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.gross_pay)"></div>
                        </div>
                        <div class="bg-slate-50 rounded-xl border border-slate-200 px-3 py-2">
                            <div class="text-[10px] uppercase font-semibold tracking-wide text-slate-500">Taxable</div>
                            <div class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.taxable_pay)"></div>
                        </div>
                        <div class="bg-slate-50 rounded-xl border border-slate-200 px-3 py-2">
                            <div class="text-[10px] uppercase font-semibold tracking-wide text-slate-500">Total Ded.</div>
                            <div class="text-xs sm:text-sm font-bold text-rose-700 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.total_deductions)"></div>
                        </div>
                        <div class="bg-emerald-50 rounded-xl border border-emerald-200 px-3 py-2">
                            <div class="text-[10px] uppercase font-semibold tracking-wide text-emerald-700">Net Pay</div>
                            <div class="text-sm sm:text-base font-extrabold text-emerald-800 tabular-nums mt-0.5" x-text="'K ' + fmt(preview.net_pay)"></div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                        <div class="text-[11px] text-slate-500">
                            <span x-show="previewing" class="text-teal-700 font-medium">Calculating ZRA / NAPSA / NHIMA...</span>
                            <template x-if="!previewing && !locked">
                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3">
                                    <button type="button" @click="resetToContract()" class="text-slate-600 hover:text-slate-900 underline font-medium">Reset to Contract Defaults</button>
                                    <button type="button" @click="bulkOpen = !bulkOpen; if (bulkOpen && !bulkBasicSalary) bulkBasicSalary = activeItem?.contract_basic || 0"
                                            class="text-navy-900 hover:text-accent font-semibold underline">
                                        Apply to All / Selected…
                                    </button>
                                </div>
                            </template>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="close()" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700">
                                Close
                            </button>
                            <template x-if="!locked">
                                <button type="button" @click="save()" :disabled="saving"
                                    class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold disabled:opacity-50">
                                    <span x-show="!saving">Save & Recalculate</span>
                                    <span x-show="saving">Saving...</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Bulk Apply to All or Selected Employees Panel --}}
                    <template x-if="!locked && bulkOpen">
                        <div class="mt-3 pt-3 border-t border-slate-200 rounded-xl bg-sky-50/70 border border-sky-200 p-4 text-left space-y-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-navy-900">Apply These Changes to Other Employees</span>
                                <button type="button" @click="bulkOpen = false" class="text-slate-500 hover:text-slate-800 font-semibold">Hide</button>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <span class="block font-semibold text-slate-700 mb-1">Apply to:</span>
                                    <div class="flex flex-wrap gap-3">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="radio" x-model="bulkScope" value="all" class="text-navy-900">
                                            <span x-text="'All employees (' + itemOrder.length + ')'"></span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="radio" x-model="bulkScope" value="selected" class="text-navy-900">
                                            <span>Selected employees</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <span class="block font-semibold text-slate-700 mb-1">How should it apply?</span>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold text-teal-800">
                                        <input type="checkbox" x-model="bulkSaveToContract" class="rounded border-teal-400 text-teal-600">
                                        <span>Save to contract (recurring)</span>
                                    </label>
                                    <span class="block text-[10px] text-slate-500" x-text="bulkSaveToContract ? 'Updates each target employee\'s active contract permanently.' : 'Once-off: applies to this draft payroll run only.'"></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 pt-1">
                                <span class="font-semibold text-slate-700">Include:</span>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" x-model="bulkApplyEarnings" class="rounded border-slate-300 text-teal-600">
                                    <span>Allowances / Earnings</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" x-model="bulkApplyDeductions" class="rounded border-slate-300 text-teal-600">
                                    <span>Deductions</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" x-model="bulkApplyBasic" class="rounded border-slate-300 text-teal-600">
                                    <span>Basic pay</span>
                                </label>
                                <template x-if="bulkApplyBasic">
                                    <input type="number" step="0.01" min="0" x-model.number="bulkBasicSalary" placeholder="Basic ZMW"
                                           class="w-32 rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs tabular-nums">
                                </template>
                            </div>

                            <template x-if="bulkScope === 'selected'">
                                <div class="rounded-lg border border-slate-200 bg-white p-2.5 max-h-36 overflow-y-auto">
                                    <div class="flex items-center justify-between mb-1.5 text-[10px] font-semibold">
                                        <span class="text-slate-500" x-text="bulkSelectedIds.length + ' selected'"></span>
                                        <span class="space-x-2">
                                            <button type="button" @click="bulkSelectedIds = itemOrder.slice()" class="text-accent hover:underline">Select all</button>
                                            <button type="button" @click="bulkSelectedIds = []" class="text-slate-500 hover:underline">Clear</button>
                                        </span>
                                    </div>
                                    <div class="grid sm:grid-cols-2 gap-1">
                                        <template x-for="id in itemOrder" :key="id">
                                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-700 cursor-pointer truncate">
                                                <input type="checkbox" :value="id" x-model="bulkSelectedIds" class="rounded border-slate-300 text-navy-900">
                                                <span class="truncate" x-text="items[id].staff_no + ' — ' + items[id].employee_name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="flex justify-end">
                                <button type="button" @click="bulkApply()" :disabled="bulkSaving"
                                        class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold disabled:opacity-50">
                                    <span x-show="!bulkSaving" x-text="bulkScope === 'all' ? 'Apply to All Employees' : 'Apply to Selected (' + bulkSelectedIds.length + ')'"></span>
                                    <span x-show="bulkSaving">Applying…</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
        </div>
    </div>
</div>

<script>
function payrollDrawer(config) {
    let uidCounter = 1;
    const tagLines = (lines) => (lines || []).map(l => ({
        _uid: uidCounter++,
        pay_component_id: l.pay_component_id ?? null,
        category: l.category || 'earning',
        code: l.code ?? null,
        name: l.name || '',
        calculation_type: l.calculation_type || 'fixed',
        rate: Number(l.rate ?? 0),
        quantity: Number(l.quantity ?? 1),
        amount: Number(l.amount ?? 0),
        is_taxable: l.is_taxable !== undefined ? Boolean(l.is_taxable) : true,
        is_pro_rata: Boolean(l.is_pro_rata),
        consent_signed: l.consent_signed !== undefined ? Boolean(l.consent_signed) : true,
        source: l.source || 'one_off',
        save_to_contract: Boolean(l.save_to_contract),
        notes: l.notes ?? null,
    }));

    return {
        items: config.items,
        itemOrder: config.itemOrder,
        components: config.components,
        locked: config.locked,
        csrf: config.csrf,
        isOpen: false,
        activeId: null,
        activeItem: null,
        form: {
            working_days_in_month: 22,
            unpaid_leave_days: 0,
            overtime_normal_hours: 0,
            overtime_holiday_hours: 0,
            lines: [],
        },
        preview: {
            basic_salary: 0,
            overtime_pay: 0,
            gross_pay: 0,
            taxable_pay: 0,
            paye: 0,
            napsa_employee: 0,
            nhima_employee: 0,
            voluntary_deductions_total: 0,
            total_deductions: 0,
            net_pay: 0,
            voluntary_ratio: 0,
            computed_lines: [],
            warnings: [],
        },
        selectedEarningComponentId: '',
        selectedDeductionComponentId: '',
        previewTimer: null,
        previewing: false,
        saving: false,
        errorMessage: '',
        bulkOpen: false,
        bulkScope: 'all',
        bulkSelectedIds: [],
        bulkSaveToContract: false,
        bulkApplyBasic: false,
        bulkBasicSalary: 0,
        bulkApplyEarnings: true,
        bulkApplyDeductions: true,
        bulkSaving: false,

        open(itemId) {
            const item = this.items[itemId];
            if (!item) return;
            this.activeId = itemId;
            this.activeItem = item;
            this.errorMessage = '';
            this.selectedEarningComponentId = '';
            this.selectedDeductionComponentId = '';

            this.form = {
                working_days_in_month: item.working_days_in_month || 22,
                unpaid_leave_days: Number(item.unpaid_leave_days || 0),
                overtime_normal_hours: Number(item.overtime_normal_hours || 0),
                overtime_holiday_hours: Number(item.overtime_holiday_hours || 0),
                lines: tagLines(item.lines),
            };

            this.preview = {
                basic_salary: Number(item.basic_salary || 0),
                overtime_pay: Number(item.overtime_pay || 0),
                gross_pay: Number(item.gross_pay || 0),
                taxable_pay: Number(item.taxable_pay || 0),
                paye: Number(item.paye || 0),
                napsa_employee: Number(item.napsa_employee || 0),
                nhima_employee: Number(item.nhima_employee || 0),
                voluntary_deductions_total: Number(item.voluntary_deductions_total || 0),
                total_deductions: Number(item.total_deductions || 0),
                net_pay: Number(item.net_pay || 0),
                voluntary_ratio: item.gross_pay > 0 ? Math.round((item.voluntary_deductions_total / item.gross_pay) * 1000) / 10 : 0,
                computed_lines: [],
                warnings: [],
            };

            this.isOpen = true;
            this.runPreview();
        },

        close() {
            this.isOpen = false;
        },

        canPrev() {
            return this.itemOrder.indexOf(this.activeId) > 0;
        },

        canNext() {
            const idx = this.itemOrder.indexOf(this.activeId);
            return idx >= 0 && idx < this.itemOrder.length - 1;
        },

        navigate(delta) {
            const idx = this.itemOrder.indexOf(this.activeId);
            const nextId = this.itemOrder[idx + delta];
            if (nextId !== undefined) this.open(nextId);
        },

        earningComponents() {
            return this.components.filter(c => c.category === 'earning');
        },

        deductionComponents() {
            return this.components.filter(c => c.category === 'deduction');
        },

        earningLines() {
            return this.form.lines.filter(l => l.category === 'earning');
        },

        deductionLines() {
            return this.form.lines.filter(l => l.category === 'deduction');
        },

        addComponentLine(category) {
            const selected = category === 'earning' ? this.selectedEarningComponentId : this.selectedDeductionComponentId;
            if (!selected) return;

            if (selected === '__custom__') {
                this.form.lines.push({
                    _uid: uidCounter++,
                    pay_component_id: null,
                    category,
                    code: null,
                    name: category === 'earning' ? 'Custom Allowance' : 'Custom Deduction',
                    calculation_type: 'fixed',
                    rate: 0,
                    quantity: 1,
                    amount: 0,
                    is_taxable: category === 'earning',
                    is_pro_rata: false,
                    consent_signed: true,
                    source: 'one_off',
                    save_to_contract: false,
                    notes: null,
                });
            } else {
                const comp = this.components.find(c => String(c.id) === String(selected));
                if (comp) {
                    this.form.lines.push({
                        _uid: uidCounter++,
                        pay_component_id: comp.id,
                        category: comp.category,
                        code: comp.code,
                        name: comp.name,
                        calculation_type: comp.calculation_type,
                        rate: Number(comp.default_value || 0),
                        quantity: 1,
                        amount: 0,
                        is_taxable: Boolean(comp.is_taxable),
                        is_pro_rata: Boolean(comp.is_pro_rata),
                        consent_signed: true,
                        source: 'one_off',
                        save_to_contract: false,
                        notes: null,
                    });
                }
            }

            if (category === 'earning') this.selectedEarningComponentId = '';
            else this.selectedDeductionComponentId = '';

            this.schedulePreview();
        },

        removeLine(index) {
            this.form.lines.splice(index, 1);
            this.schedulePreview();
        },

        resetToContract() {
            if (!this.activeItem) return;
            this.form.unpaid_leave_days = 0;
            this.form.overtime_normal_hours = 0;
            this.form.overtime_holiday_hours = 0;
            this.form.lines = tagLines(this.activeItem.default_lines);
            this.runPreview();
        },

        lineComputedAmount(line) {
            const contractBasic = Number(this.activeItem?.contract_basic || 0);
            const workDays = Math.max(1, Number(this.form.working_days_in_month || 22));
            const unpaid = Math.max(0, Number(this.form.unpaid_leave_days || 0));
            const proRata = Math.max(0, (workDays - unpaid) / workDays);
            const effBasic = contractBasic * proRata;
            const rate = Math.max(0, Number(line.rate || 0));
            const qty = Math.max(0, Number(line.quantity || 1));

            if (line.category === 'earning') {
                let raw = rate;
                if (line.calculation_type === 'percentage_basic' || line.calculation_type === 'percentage_gross') {
                    raw = contractBasic * (rate / 100);
                } else if (line.calculation_type === 'rate_x_qty') {
                    raw = rate * qty;
                }
                return line.is_pro_rata ? raw * proRata : raw;
            } else {
                if (line.calculation_type === 'percentage_basic') return effBasic * (rate / 100);
                if (line.calculation_type === 'percentage_gross') return Number(this.preview.gross_pay || 0) * (rate / 100);
                if (line.calculation_type === 'rate_x_qty') return rate * qty;
                return rate;
            }
        },

        schedulePreview() {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.runPreview(), 220);
        },

        buildPayload() {
            return {
                working_days_in_month: Number(this.form.working_days_in_month || 22),
                unpaid_leave_days: Math.max(0, Number(this.form.unpaid_leave_days || 0)),
                overtime_normal_hours: Math.max(0, Number(this.form.overtime_normal_hours || 0)),
                overtime_holiday_hours: Math.max(0, Number(this.form.overtime_holiday_hours || 0)),
                lines: this.form.lines
                    .filter(l => (l.name || '').trim() !== '')
                    .map(l => ({
                        pay_component_id: l.pay_component_id || null,
                        category: l.category,
                        code: l.code || null,
                        name: (l.name || '').trim(),
                        calculation_type: l.calculation_type,
                        rate: Math.max(0, Number(l.rate || 0)),
                        quantity: Math.max(0, Number(l.quantity || 1)),
                        is_taxable: Boolean(l.is_taxable),
                        is_pro_rata: Boolean(l.is_pro_rata),
                        consent_signed: Boolean(l.consent_signed),
                        source: l.source || 'one_off',
                        save_to_contract: Boolean(l.save_to_contract),
                        notes: l.notes || null,
                    })),
            };
        },

        async runPreview() {
            if (!this.activeItem) return;
            this.previewing = true;
            try {
                const res = await fetch(this.activeItem.preview_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(this.buildPayload()),
                });
                if (res.ok) {
                    const data = await res.json();
                    this.preview = data;
                }
            } catch (e) {
                // ignore transient network errors during typing
            } finally {
                this.previewing = false;
            }
        },

        async save() {
            if (!this.activeItem || this.locked) return;
            this.saving = true;
            this.errorMessage = '';
            try {
                const res = await fetch(this.activeItem.update_url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(this.buildPayload()),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.errorMessage = data.message || 'Please check your entries and try again.';
                    return;
                }
                window.location.reload();
            } catch (e) {
                this.errorMessage = 'Network error while saving adjustments.';
            } finally {
                this.saving = false;
            }
        },

        async bulkApply() {
            if (!this.activeItem || this.locked) return;
            this.bulkSaving = true;
            this.errorMessage = '';
            try {
                const payload = {
                    ...this.buildPayload(),
                    scope: this.bulkScope,
                    target_item_ids: this.bulkScope === 'selected' ? this.bulkSelectedIds.map(Number) : [],
                    save_to_contract: Boolean(this.bulkSaveToContract),
                    apply_basic: Boolean(this.bulkApplyBasic),
                    basic_salary: this.bulkApplyBasic ? Number(this.bulkBasicSalary || 0) : null,
                    apply_earnings: Boolean(this.bulkApplyEarnings),
                    apply_deductions: Boolean(this.bulkApplyDeductions),
                };
                const res = await fetch(this.activeItem.bulk_apply_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.errorMessage = data.message || 'Could not apply changes to other employees.';
                    return;
                }
                window.location.reload();
            } catch (e) {
                this.errorMessage = 'Network error while applying bulk changes.';
            } finally {
                this.bulkSaving = false;
            }
        },

        fmt(val) {
            return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    };
}

function waSendPopup() {
    return {
        open: false,
        state: 'sending', // sending | success | error
        name: '',
        phone: '',
        message: '',
        fallbackUrl: '',
        progress: 15,
        timer: null,
        async start(detail) {
            this.name = detail.name || 'Employee';
            this.phone = detail.phone || '';
            this.message = 'Sending payslip PDF via WhatsApp…';
            this.fallbackUrl = '';
            this.state = 'sending';
            this.progress = 20;
            this.open = true;

            clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (this.progress < 85) this.progress += Math.random() * 14;
            }, 350);

            try {
                const res = await fetch(detail.url, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const d = await res.json();
                clearInterval(this.timer);
                if (!res.ok || !d.ok) {
                    this.state = 'error';
                    this.progress = 100;
                    this.message = d.error || d.message || 'Could not send payslip via WhatsApp.';
                    return;
                }
                this.progress = 100;
                this.state = 'success';
                this.message = d.message || 'Payslip sent via WhatsApp!';
                if (d.fallback_url) {
                    this.fallbackUrl = d.fallback_url;
                    window.open(d.fallback_url, '_blank', 'noopener');
                }
            } catch (e) {
                clearInterval(this.timer);
                this.state = 'error';
                this.progress = 100;
                this.message = e.message || 'Network error while sending.';
            }
        },
        close() {
            clearInterval(this.timer);
            this.open = false;
        }
    };
}
</script>

{{-- WhatsApp Send Progress Popup --}}
<div x-data="waSendPopup()"
     @wa-send.window="start($event.detail)"
     @keydown.escape.window="if (open && state !== 'sending') close()"
     x-show="open" x-cloak
     class="fixed inset-0 z-[60] flex items-center justify-center p-4"
     aria-modal="true" role="dialog">
    <div @click="if (state !== 'sending') close()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>
    <div class="relative z-10 w-full max-w-sm rounded-2xl bg-white border border-slate-200 p-6 space-y-4 text-center">
        <div class="mx-auto h-12 w-12 rounded-2xl flex items-center justify-center text-xl font-bold"
             :class="{
                 'bg-emerald-50 text-emerald-700 border border-emerald-200': state === 'sending' || state === 'success',
                 'bg-rose-50 text-rose-700 border border-rose-200': state === 'error'
             }">
            <span x-show="state === 'sending'" class="animate-spin inline-block h-5 w-5 rounded-full border-2 border-emerald-600 border-t-transparent"></span>
            <span x-show="state === 'success'" x-cloak>✓</span>
            <span x-show="state === 'error'" x-cloak>!</span>
        </div>

        <div>
            <h3 class="text-base font-bold text-slate-900"
                x-text="state === 'sending' ? 'Sending via WhatsApp…' : (state === 'success' ? 'Sent!' : 'Could not send')"></h3>
            <p class="text-xs text-slate-500 mt-1" x-text="name + (phone ? ' · ' + phone : '')"></p>
            <p class="text-sm text-slate-700 mt-2" x-text="message"></p>
        </div>

        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full rounded-full transition-all duration-300"
                 :class="state === 'error' ? 'bg-rose-600' : 'bg-emerald-600'"
                 :style="'width: ' + Math.min(100, progress) + '%'"></div>
        </div>

        <div class="flex justify-center gap-2 pt-1" x-show="state !== 'sending'" x-cloak>
            <a x-show="fallbackUrl" :href="fallbackUrl" target="_blank" rel="noopener"
               class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                Open WhatsApp
            </a>
            <button type="button" @click="close()"
                    class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">
                Done
            </button>
        </div>
    </div>
</div>
@endsection
