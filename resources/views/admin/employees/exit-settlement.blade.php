@extends('layouts.app')
@section('title', 'Exit & Gratuity Settlement — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">People &amp; Compliance</p>
        <h1 class="text-2xl font-bold text-slate-900">Exit &amp; Gratuity Settlement Calculator</h1>
        <p class="text-sm text-slate-500">Compute pro-rata pay, leave encashment, notice pay, fixed-term gratuity, redundancy severance, and loan deductions under the Zambia Employment Code Act No. 3 of 2019.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 text-center">← Employees</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-5 gap-6"
     x-data="{
         employeeId: @js((string) ($selectedEmployeeId ?? $employees->first()?->id ?? '')),
         exitDate: @js(now()->toDateString()),
         reason: 'resignation',
         noticeDays: 0,
         includeGratuity: false,
         gratuityRate: 25,
         includeSeverance: false,
         busy: false,
         error: '',
         s: null,
         fmt(n) { return 'ZMW ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
         onReasonChange() {
             if (this.reason === 'redundancy') this.includeSeverance = true;
             if (this.reason === 'end_of_contract') this.includeGratuity = true;
             this.$nextTick(() => this.calc());
         },
         async calc() {
             if (!this.employeeId) return;
             this.error = '';
             this.busy = true;
             try {
                 const res = await fetch(@js(route('employees.exit-settlement.calculate')), {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content
                     },
                     body: JSON.stringify({
                         employee_id: Number(this.employeeId),
                         exit_date: this.exitDate,
                         reason: this.reason,
                         notice_days: Number(this.noticeDays || 0),
                         include_gratuity: !!this.includeGratuity,
                         gratuity_rate: Number(this.gratuityRate || 0),
                         include_severance: !!this.includeSeverance
                     })
                 });
                 const d = await res.json();
                 if (!res.ok) throw new Error(d.message || 'Could not calculate settlement.');
                 this.s = d;
             } catch (e) {
                 this.error = e.message;
             } finally {
                 this.busy = false;
             }
         }
     }"
     x-init="if (employeeId) calc()">

    <form method="POST" action="{{ route('employees.exit-settlement.pdf') }}" data-download class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-4">
        @csrf
        <h2 class="text-base font-bold text-slate-900">Exit Details</h2>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Employee *</label>
            <select name="employee_id" x-model="employeeId" @change="calc()" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @forelse($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->staff_no }})</option>
                @empty
                    <option value="">No active employees</option>
                @endforelse
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Exit Date *</label>
                <input type="date" name="exit_date" x-model="exitDate" @change="calc()" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Notice Days Paid</label>
                <input type="number" name="notice_days" min="0" max="180" x-model="noticeDays" @input="calc()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Exit *</label>
            <select name="reason" x-model="reason" @change="onReasonChange()" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach($reasons as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="space-y-2 pt-1">
            <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="include_gratuity" value="1" x-model="includeGratuity" @change="$nextTick(() => calc())" class="mt-0.5 rounded border-slate-300">
                <span><strong>Include Fixed-Term Gratuity</strong> <span class="text-slate-500">(contract rate or 25% default)</span></span>
            </label>
            <div x-show="includeGratuity" x-cloak class="pl-6">
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Gratuity Rate (%)</label>
                <input type="number" name="gratuity_rate" min="0" max="100" step="0.5" x-model="gratuityRate" @input="$nextTick(() => calc())" class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
            </div>
            <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="include_severance" value="1" x-model="includeSeverance" @change="$nextTick(() => calc())" class="mt-0.5 rounded border-slate-300">
                <span><strong>Include Severance Pay</strong> <span class="text-slate-500">(2 months' basic per completed year)</span></span>
            </label>
        </div>

        <button type="submit" :disabled="!s" class="w-full px-4 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 disabled:opacity-50 text-white text-sm font-semibold">
            Download Settlement &amp; Certificate PDF
        </button>

        <p x-show="error" x-cloak x-text="error" class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700"></p>
    </form>

    <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Estimated Final Settlement</p>
                <div class="text-3xl font-extrabold text-navy-900 tabular-nums mt-0.5" x-text="s ? fmt(s.net_settlement) : '—'">—</div>
                <p class="text-xs text-slate-500 mt-1" x-show="s">
                    <span x-text="s?.employee?.name"></span> · Served <strong x-text="s?.months_served + ' months'"></strong>
                    (<span x-text="s?.completed_years + ' completed yr(s)'"></span>) · Daily rate: <strong x-text="fmt(s?.daily_rate)"></strong>
                </p>
            </div>
        </div>

        <div x-show="s" x-cloak class="divide-y divide-slate-100 text-sm border-t border-slate-100">
            <div class="py-2.5 flex justify-between"><span class="text-slate-600">Pro-rata Salary (<span x-text="s?.working_days_served"></span> working days)</span><span class="font-semibold tabular-nums" x-text="fmt(s?.pro_rata_salary)"></span></div>
            <div class="py-2.5 flex justify-between"><span class="text-slate-600">Accrued Leave Payout (<span x-text="s?.leave_days"></span> days)</span><span class="font-semibold tabular-nums" x-text="fmt(s?.leave_payout)"></span></div>
            <div class="py-2.5 flex justify-between"><span class="text-slate-600">Notice Pay (<span x-text="s?.notice_days"></span> days)</span><span class="font-semibold tabular-nums" x-text="fmt(s?.notice_pay)"></span></div>
            <div class="py-2.5 flex justify-between gap-2">
                <span class="text-slate-600">
                    Fixed-Term Gratuity (<span x-text="s?.gratuity_rate_pct"></span>%)
                    <span x-show="s?.include_gratuity && s?.months_served === 0" x-cloak class="block text-[11px] text-amber-700">0 full months served — gratuity accrues after 1+ month.</span>
                </span>
                <span class="font-semibold tabular-nums whitespace-nowrap" x-text="fmt(s?.gratuity)"></span>
            </div>
            <div class="py-2.5 flex justify-between"><span class="text-slate-600">Severance Pay (Redundancy)</span><span class="font-semibold tabular-nums" x-text="fmt(s?.severance)"></span></div>
            <div class="py-2.5 flex justify-between font-semibold text-slate-900 bg-slate-50/60 px-2 rounded"><span>Total Gross Entitlements</span><span class="tabular-nums" x-text="fmt(s?.total_earnings)"></span></div>
            <div class="py-2.5 flex justify-between text-rose-700"><span>Less: Pending Loan Balances</span><span class="font-semibold tabular-nums" x-text="'- ' + fmt(s?.loan_balance)"></span></div>
            <div class="py-3 flex justify-between text-base font-extrabold text-emerald-700"><span>Net Payable Settlement</span><span class="tabular-nums" x-text="fmt(s?.net_settlement)"></span></div>
        </div>
        <p class="text-[11px] text-slate-400">Note: Statutory tax treatment on terminal benefits (e.g. redundancy/gratuity exemptions under ZRA rules) should be verified before final payout.</p>
    </div>
</div>
@endsection
