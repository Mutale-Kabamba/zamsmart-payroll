@extends('layouts.app')

@section('title', 'Pay Adjustments Wizard — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Payroll &amp; Time</p>
        <h1 class="text-2xl font-bold text-slate-900">Global Pay Adjustments Wizard</h1>
        <p class="text-sm text-slate-500">Adjust basic salaries (permanent contract only), allowances, and deductions for one, selected, or all employees. HR initiates; Admin approves.</p>
    </div>
    <a href="{{ route('payroll.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">← Payroll Runs</a>
</div>

@php
    $employeesJson = $employees->map(fn ($e) => [
        'id' => $e->id,
        'staff_no' => $e->staff_no,
        'name' => $e->full_name,
        'department' => $e->department ?: 'Unassigned',
        'sector' => $e->wage_sector ?: $e->job_category,
        'contract_type' => $e->activeContract?->contract_type ?? 'none',
        'currency' => $e->activeContract?->currency ?? 'ZMW',
        'basic_salary' => (float) ($e->activeContract?->basic_salary ?? 0),
        'has_contract' => $e->activeContract !== null,
    ])->values();
    $componentsJson = $payComponents->map(fn ($c) => [
        'code' => $c->code,
        'name' => $c->name,
        'category' => $c->category,
        'calculation_type' => $c->calculation_type,
        'default_value' => (float) $c->default_value,
        'is_taxable' => (bool) $c->is_taxable,
        'is_pro_rata' => (bool) $c->is_pro_rata,
        'requires_consent' => (bool) $c->requires_consent,
    ])->values();
@endphp

<div x-data="payWizard({
        employees: @js($employeesJson),
        components: @js($componentsJson),
        previewUrl: @js(route('payroll.adjustments.preview')),
        csrf: @js(csrf_token()),
     })" class="space-y-6">

    {{-- Stepper Bar --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs font-semibold">
            @foreach([1 => '1. Changes', 2 => '2. Employees', 3 => '3. Scope & Duration', 4 => '4. Preview & Submit'] as $num => $label)
                <button type="button" @click="goStep({{ $num }})"
                        :class="step === {{ $num }} ? 'bg-navy-900 text-white' : (step > {{ $num }} ? 'bg-sky-50 text-navy-900 border border-sky-200' : 'bg-slate-50 text-slate-500 border border-slate-200')"
                        class="px-3 py-2 rounded-lg text-center transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('payroll.adjustments.store') }}" class="bg-white rounded-xl border border-slate-200 p-6">
        @csrf

        {{-- STEP 1: Changes --}}
        <div x-show="step === 1" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batch Title *</label>
                    <input name="title" x-model="title" required placeholder="e.g. 2027 Annual Increment (10%)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reason / Notes</label>
                    <input name="reason" x-model="reason" placeholder="Optional note for audit trail and approver" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            {{-- Basic Pay Rule (locked to Contract scope) --}}
            <div class="rounded-xl border border-slate-200 bg-sky-50/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-sm font-bold text-navy-900">
                        <input type="checkbox" name="basic_enabled" value="1" x-model="basicEnabled" @change="if(basicEnabled) scope = 'contract'" class="rounded border-slate-300">
                        Adjust Basic Pay
                    </label>
                    <span class="text-[11px] font-semibold text-slate-500 bg-white border border-slate-200 rounded-full px-2.5 py-0.5">Contract (Permanent) Only</span>
                </div>
                <div x-show="basicEnabled" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Adjustment Mode</label>
                        <select name="basic_mode" x-model="basicMode" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            <option value="increase_percent">Increase by %</option>
                            <option value="decrease_percent">Decrease by %</option>
                            <option value="increase_fixed">Increase by Fixed Amount</option>
                            <option value="decrease_fixed">Decrease by Fixed Amount</option>
                            <option value="set_exact">Set Exact Basic Salary</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Value (% or K)</label>
                        <input type="number" step="0.01" min="0" name="basic_value" x-model="basicValue" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Round to Nearest (Optional)</label>
                        <select name="basic_round_to" x-model="basicRoundTo" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            <option value="0">Exact (no rounding)</option>
                            <option value="1">Nearest K1</option>
                            <option value="10">Nearest K10</option>
                            <option value="50">Nearest K50</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Other Earnings & Deductions --}}
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Other Earnings &amp; Deductions</h3>
                        <p class="text-xs text-slate-500">Add, update, or remove allowances and voluntary deductions.</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="addLine('earning')" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold hover:bg-emerald-100">+ Add Earning</button>
                        <button type="button" @click="addLine('deduction')" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold hover:bg-rose-100">+ Add Deduction</button>
                    </div>
                </div>

                <template x-if="lines.length === 0">
                    <div class="rounded-lg border border-dashed border-slate-200 px-4 py-5 text-center text-xs text-slate-500">
                        No allowance or deduction lines added yet.
                    </div>
                </template>

                <template x-for="(line, idx) in lines" :key="idx">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                        <input type="hidden" :name="`lines[${idx}][category]`" :value="line.category">
                        <input type="hidden" :name="`lines[${idx}][code]`" :value="line.code">
                        <div class="md:col-span-2">
                            <label class="block font-semibold text-slate-600 mb-1">Action</label>
                            <select :name="`lines[${idx}][action]`" x-model="line.action" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                                <option value="add">Add / Update</option>
                                <option value="remove">Remove</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1" x-text="line.category === 'earning' ? 'Earning Component' : 'Deduction Component'"></label>
                            <select @change="pickComponent(idx, $event.target.value)" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 mb-1">
                                <option value="">— Pick from catalog —</option>
                                <template x-for="c in components.filter(x => x.category === line.category)" :key="c.code">
                                    <option :value="c.code" x-text="c.name"></option>
                                </template>
                            </select>
                            <input :name="`lines[${idx}][name]`" x-model="line.name" required placeholder="Component name" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1">
                        </div>
                        <div class="md:col-span-2" x-show="line.action === 'add'">
                            <label class="block font-semibold text-slate-600 mb-1">Basis</label>
                            <select :name="`lines[${idx}][calculation_type]`" x-model="line.calculation_type" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                                <option value="fixed">Fixed (K)</option>
                                <option value="percentage_basic">% Basic</option>
                                <option value="percentage_gross">% Gross</option>
                                <option value="rate_x_qty">Rate × Qty</option>
                            </select>
                        </div>
                        <div class="md:col-span-2" x-show="line.action === 'add'">
                            <label class="block font-semibold text-slate-600 mb-1">Rate / Amount</label>
                            <input type="number" step="0.01" min="0" :name="`lines[${idx}][rate]`" x-model="line.rate" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5">
                        </div>
                        <div class="md:col-span-2 flex flex-col gap-1" x-show="line.action === 'add'">
                            <label x-show="line.category === 'earning'" class="inline-flex items-center gap-1">
                                <input type="checkbox" :name="`lines[${idx}][is_taxable]`" value="1" x-model="line.is_taxable"> Taxable
                            </label>
                            <label x-show="line.category === 'deduction'" class="inline-flex items-center gap-1">
                                <input type="checkbox" :name="`lines[${idx}][consent_signed]`" value="1" x-model="line.consent_signed"> ECA s.68 consent
                            </label>
                        </div>
                        <div class="md:col-span-1 flex justify-end">
                            <button type="button" @click="lines.splice(idx, 1)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold">✕</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- STEP 2: Employees --}}
        <div x-show="step === 2" x-cloak class="space-y-4">
            <div class="flex flex-wrap gap-3 text-xs font-semibold">
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer" :class="targetType === 'all' ? 'border-navy-900 bg-sky-50 text-navy-900' : 'border-slate-200'">
                    <input type="radio" name="target_type" value="all" x-model="targetType"> All Active Employees (<span x-text="employees.filter(e => e.has_contract).length"></span>)
                </label>
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer" :class="targetType === 'selected' ? 'border-navy-900 bg-sky-50 text-navy-900' : 'border-slate-200'">
                    <input type="radio" name="target_type" value="selected" x-model="targetType"> Selected Employees (<span x-text="selectedIds.length"></span>)
                </label>
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer" :class="targetType === 'one' ? 'border-navy-900 bg-sky-50 text-navy-900' : 'border-slate-200'">
                    <input type="radio" name="target_type" value="one" x-model="targetType"> Single Employee
                </label>
            </div>

            <div x-show="targetType !== 'all'" class="space-y-3">
                <template x-for="id in selectedIds" :key="'hid-' + id">
                    <input type="hidden" name="target_employee_ids[]" :value="id">
                </template>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <input type="text" x-model="search" placeholder="Search by name or staff no..." class="rounded-lg border border-slate-300 px-3 py-2">
                    <select x-model="filterDept" class="rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}">{{ $dept }}</option>
                        @endforeach
                    </select>
                    <select x-model="filterCurrency" class="rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">All Currencies</option>
                        <option value="ZMW">ZMW only</option>
                        <option value="USD">USD only</option>
                    </select>
                </div>

                <div class="max-h-72 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100 text-xs">
                    <template x-for="emp in filteredEmployees" :key="emp.id">
                        <label class="flex items-center gap-3 px-3 py-2 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" :value="emp.id"
                                   :checked="selectedIds.includes(emp.id)"
                                   @change="toggleEmp(emp.id)"
                                   class="rounded border-slate-300">
                            <span class="font-semibold text-slate-900" x-text="emp.name"></span>
                            <span class="text-slate-400 font-mono" x-text="emp.staff_no"></span>
                            <span class="text-slate-500" x-text="emp.department"></span>
                            <span class="ml-auto tabular-nums font-semibold text-slate-700" x-text="emp.currency + ' ' + Number(emp.basic_salary).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></span>
                        </label>
                    </template>
                </div>
            </div>
        </div>

        {{-- STEP 3: Scope & Duration --}}
        <div x-show="step === 3" x-cloak class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <label class="rounded-xl border p-4 cursor-pointer transition" :class="scope === 'contract' ? 'border-navy-900 bg-sky-50' : 'border-slate-200 hover:border-slate-300'">
                    <div class="flex items-center gap-2 font-bold text-slate-900">
                        <input type="radio" name="scope" value="contract" x-model="scope">
                        Permanent (Contract)
                    </div>
                    <p class="text-slate-500 mt-1">Updates active employee contracts. Required for Basic Pay increments.</p>
                </label>
                <label class="rounded-xl border p-4 transition" :class="[scope === 'seasonal' ? 'border-navy-900 bg-sky-50' : 'border-slate-200', basicEnabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-slate-300']">
                    <div class="flex items-center gap-2 font-bold text-slate-900">
                        <input type="radio" name="scope" value="seasonal" x-model="scope" :disabled="basicEnabled">
                        Seasonal / Date Window
                    </div>
                    <p class="text-slate-500 mt-1">Automatically applies between two pay periods, then stops. Allowances &amp; deductions only.</p>
                </label>
                <label class="rounded-xl border p-4 transition" :class="[scope === 'one_off' ? 'border-navy-900 bg-sky-50' : 'border-slate-200', basicEnabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-slate-300']">
                    <div class="flex items-center gap-2 font-bold text-slate-900">
                        <input type="radio" name="scope" value="one_off" x-model="scope" :disabled="basicEnabled">
                        One-Off (Draft Run)
                    </div>
                    <p class="text-slate-500 mt-1">Applies to one selected draft payroll run without altering contracts.</p>
                </label>
            </div>

            <div x-show="scope === 'seasonal'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-md text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">From Period (YYYY-MM)</label>
                    <input type="month" name="start_period" x-model="startPeriod" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">To Period (YYYY-MM)</label>
                    <input type="month" name="end_period" x-model="endPeriod" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div x-show="scope === 'one_off'" x-cloak class="max-w-md text-xs">
                <label class="block font-semibold text-slate-700 mb-1">Target Draft Payroll Run</label>
                <select name="payroll_run_id" x-model="payrollRunId" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">— Select draft run —</option>
                    @foreach($draftRuns as $run)
                        <option value="{{ $run->id }}">{{ $run->displayName() }} ({{ $run->period }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- STEP 4: Dry-Run Preview & Submit --}}
        <div x-show="step === 4" x-cloak class="space-y-4">
            <div x-show="loadingPreview" class="py-8 text-center text-sm text-slate-500">Calculating dry-run preview…</div>
            <template x-if="!loadingPreview && previewData">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                            <span class="text-slate-500 block">Affected Employees</span>
                            <span class="text-xl font-bold text-navy-900" x-text="previewData.rows.length"></span>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                            <span class="text-slate-500 block">Monthly Basic Pay Delta</span>
                            <span class="text-xl font-bold" :class="previewData.total_basic_delta >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                  x-text="(previewData.total_basic_delta >= 0 ? '+' : '') + 'K ' + Number(previewData.total_basic_delta).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></span>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                            <span class="text-slate-500 block">Compliance Flags</span>
                            <span class="text-sm font-semibold" :class="(previewData.below_floor_count + previewData.missing_consent_count) > 0 ? 'text-amber-700' : 'text-emerald-700'"
                                  x-text="previewData.below_floor_count + ' below floor · ' + previewData.missing_consent_count + ' missing ECA s.68'"></span>
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2">Employee</th>
                                    <th class="px-3 py-2 text-right">Current Basic</th>
                                    <th class="px-3 py-2 text-right">New Basic</th>
                                    <th class="px-3 py-2 text-right">Delta</th>
                                    <th class="px-3 py-2">Compliance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="row in previewData.rows" :key="row.employee_id">
                                    <tr>
                                        <td class="px-3 py-2">
                                            <span class="font-semibold text-slate-900" x-text="row.full_name"></span>
                                            <span class="text-[10px] text-slate-400 block" x-text="row.staff_no + ' · ' + row.department"></span>
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums" x-text="row.currency + ' ' + Number(row.old_basic).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></td>
                                        <td class="px-3 py-2 text-right tabular-nums font-semibold" x-text="row.currency + ' ' + Number(row.new_basic).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></td>
                                        <td class="px-3 py-2 text-right tabular-nums font-semibold" :class="row.basic_delta >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                            x-text="(row.basic_delta >= 0 ? '+' : '') + Number(row.basic_delta).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></td>
                                        <td class="px-3 py-2">
                                            <span x-show="row.below_floor" class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-semibold">Below floor</span>
                                            <span x-show="row.missing_consent" class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] font-semibold">No ECA s.68</span>
                                            <span x-show="!row.below_floor && !row.missing_consent" class="text-emerald-600 font-semibold text-[10px]">OK</span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    @can('approve-payroll')
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="apply_immediately" value="1" checked x-model="applyImmediately" class="rounded border-slate-300">
                            Approve &amp; apply immediately (updates employee contracts and draft payroll runs right away)
                        </label>
                    @endcan
                </div>
            </template>
        </div>

        {{-- Wizard Navigation Buttons --}}
        <div class="mt-6 pt-4 border-t border-slate-200 flex items-center justify-between gap-3">
            <button type="button" x-show="step > 1" @click="step--" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">← Back</button>
            <div class="ml-auto flex gap-2">
                <button type="button" x-show="step < 4" @click="goStep(step + 1)" class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">Next →</button>
                <button type="submit" x-show="step === 4" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                    @can('approve-payroll')
                        <span x-text="applyImmediately ? 'Approve & Apply Now' : 'Submit for Approval'">Approve &amp; Apply Now</span>
                    @else
                        Submit for Admin Approval
                    @endcan
                </button>
            </div>
        </div>
    </form>

    {{-- History & Approval Queue --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-3">Adjustment Batches &amp; Approval History</h2>
        @if($batches->isEmpty())
            <p class="text-xs text-slate-500">No global adjustment batches created yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-2">Batch</th>
                            <th class="px-3 py-2">Scope</th>
                            <th class="px-3 py-2 text-right">Staff</th>
                            <th class="px-3 py-2 text-right">Basic Δ</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($batches as $batch)
                            <tr>
                                <td class="px-3 py-2">
                                    <span class="font-semibold text-slate-900 block">{{ $batch->title }}</span>
                                    <span class="text-[10px] text-slate-400">By {{ $batch->creator?->name ?? 'System' }} · {{ $batch->created_at->format('d M Y') }}</span>
                                </td>
                                <td class="px-3 py-2 capitalize">
                                    {{ str_replace('_', ' ', $batch->scope) }}
                                    @if($batch->scope === 'seasonal')
                                        <span class="block text-[10px] text-slate-400">{{ $batch->start_period }} → {{ $batch->end_period }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $batch->affected_count }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">K {{ number_format($batch->total_basic_delta, 2) }}</td>
                                <td class="px-3 py-2">
                                    @php
                                        $badge = match($batch->status) {
                                            'applied' => 'bg-emerald-50 text-emerald-700',
                                            'pending_approval' => 'bg-amber-50 text-amber-800',
                                            'reverted' => 'bg-slate-100 text-slate-600',
                                            default => 'bg-rose-50 text-rose-700',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $badge }}">{{ str_replace('_', ' ', ucfirst($batch->status)) }}</span>
                                </td>
                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-1">
                                    @can('approve-payroll')
                                        @if($batch->isPending())
                                            <form method="POST" action="{{ route('payroll.adjustments.approve', $batch) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[10px] font-semibold hover:bg-emerald-700">Approve &amp; Apply</button>
                                            </form>
                                            <form method="POST" action="{{ route('payroll.adjustments.reject', $batch) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-700 text-[10px] font-semibold hover:bg-rose-100">Reject</button>
                                            </form>
                                        @elseif($batch->isApplied())
                                            <form method="POST" action="{{ route('payroll.adjustments.revert', $batch) }}" class="inline" onsubmit="return confirm('Revert this adjustment batch?');">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold hover:bg-slate-200">Revert Batch</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script>
function payWizard(cfg) {
    return {
        step: 1,
        title: '',
        reason: '',
        scope: 'contract',
        targetType: 'all',
        selectedIds: [],
        search: '',
        filterDept: '',
        filterCurrency: '',
        basicEnabled: true,
        basicMode: 'increase_percent',
        basicValue: 0,
        basicRoundTo: 0,
        lines: [],
        payrollRunId: '',
        startPeriod: '{{ now()->format('Y-m') }}',
        endPeriod: '{{ now()->addMonths(2)->format('Y-m') }}',
        applyImmediately: true,
        employees: cfg.employees,
        components: cfg.components,
        loadingPreview: false,
        previewData: null,

        get filteredEmployees() {
            const q = this.search.toLowerCase();
            return this.employees.filter(e => {
                if (!e.has_contract) return false;
                if (this.filterDept && e.department !== this.filterDept) return false;
                if (this.filterCurrency && e.currency !== this.filterCurrency) return false;
                if (q && !`${e.name} ${e.staff_no}`.toLowerCase().includes(q)) return false;
                return true;
            });
        },
        toggleEmp(id) {
            if (this.targetType === 'one') {
                this.selectedIds = [id];
                return;
            }
            const i = this.selectedIds.indexOf(id);
            if (i >= 0) this.selectedIds.splice(i, 1);
            else this.selectedIds.push(id);
        },
        addLine(category) {
            this.lines.push({
                category,
                action: 'add',
                code: '',
                name: '',
                calculation_type: 'fixed',
                rate: 0,
                quantity: 1,
                is_taxable: category === 'earning',
                consent_signed: true,
            });
        },
        pickComponent(idx, code) {
            const comp = this.components.find(c => c.code === code);
            if (!comp) return;
            this.lines[idx].code = comp.code;
            this.lines[idx].name = comp.name;
            this.lines[idx].calculation_type = comp.calculation_type;
            this.lines[idx].rate = comp.default_value;
            this.lines[idx].is_taxable = comp.is_taxable;
        },
        async goStep(target) {
            this.step = target;
            if (target === 4) {
                await this.loadPreview();
            }
        },
        async loadPreview() {
            this.loadingPreview = true;
            try {
                const res = await fetch(cfg.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrf,
                    },
                    body: JSON.stringify({
                        title: this.title || 'Preview',
                        scope: this.scope,
                        target_type: this.targetType,
                        target_employee_ids: this.selectedIds,
                        payroll_run_id: this.payrollRunId || null,
                        start_period: this.startPeriod,
                        end_period: this.endPeriod,
                        basic_enabled: this.basicEnabled,
                        basic_mode: this.basicMode,
                        basic_value: this.basicValue,
                        basic_round_to: this.basicRoundTo,
                        lines: this.lines,
                    }),
                });
                if (res.ok) this.previewData = await res.json();
            } finally {
                this.loadingPreview = false;
            }
        },
    };
}
</script>
@endsection
