@extends('layouts.app')
@section('title', 'Gross-Up Salary Calculator — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Payroll &amp; Operations</p>
        <h1 class="text-2xl font-bold text-slate-900">Gross-Up Salary Calculator</h1>
        <p class="text-sm text-slate-500">Enter a target take-home (Net Pay) to reverse-calculate the exact Gross Basic Salary under <span class="font-medium text-slate-700">{{ $rules?->name ?? 'active Zambia statutory rules' }}</span>.</p>
    </div>
    <a href="{{ route('employees.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 text-center">
        + Add Employee
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-5 gap-6"
     x-data="{
         targetNet: '15000',
         taxableAllow: '0',
         nonTaxableAllow: '0',
         napsaExempt: false,
         busy: false,
         error: '',
         result: null,
         copied: false,
         fmt(n) { return 'ZMW ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
         async solve() {
             this.error = '';
             this.busy = true;
             try {
                 const res = await fetch(@js(route('payroll.gross-up.calculate')), {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content
                     },
                     body: JSON.stringify({
                         target_net: Number(this.targetNet || 0),
                         taxable_allowances: Number(this.taxableAllow || 0),
                         non_taxable_allowances: Number(this.nonTaxableAllow || 0),
                         napsa_exempt: !!this.napsaExempt
                     })
                 });
                 const d = await res.json();
                 if (!res.ok) throw new Error(d.message || 'Could not calculate gross salary.');
                 this.result = d;
             } catch (e) {
                 this.error = e.message;
             } finally {
                 this.busy = false;
             }
         },
         copyBasic() {
             if (!this.result) return;
             navigator.clipboard.writeText(String(this.result.basic_salary.toFixed(2)));
             this.copied = true;
             setTimeout(() => this.copied = false, 1500);
         }
     }"
     x-init="solve()">

    {{-- Input Form --}}
    <form @submit.prevent="solve()" class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-bold text-slate-900">Target Take-Home</h2>

        <div>
            <label for="gu-net" class="block text-xs font-semibold text-slate-700 mb-1">Desired Net Pay (ZMW / month) *</label>
            <input id="gu-net" type="number" step="0.01" min="100" x-model="targetNet" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base font-bold text-slate-900 tabular-nums">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="gu-taxable" class="block text-xs font-semibold text-slate-700 mb-1">Taxable Allowances</label>
                <input id="gu-taxable" type="number" step="0.01" min="0" x-model="taxableAllow"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label for="gu-nontaxable" class="block text-xs font-semibold text-slate-700 mb-1">Non-Taxable Allowances</label>
                <input id="gu-nontaxable" type="number" step="0.01" min="0" x-model="nonTaxableAllow"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
            </div>
        </div>

        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer pt-1">
            <input type="checkbox" x-model="napsaExempt" class="mt-0.5 rounded border-slate-300">
            <span>
                <strong class="text-slate-900">NAPSA Exempt</strong>
                <span class="block text-slate-500">Only for verified pre-Feb 2000 PSPF/LASF or formal exemption holders.</span>
            </span>
        </label>

        <button type="submit" :disabled="busy"
                class="w-full px-4 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 disabled:opacity-60 text-white text-sm font-semibold transition">
            <span x-show="!busy">Calculate Required Gross</span>
            <span x-show="busy" x-cloak>Calculating…</span>
        </button>

        <p x-show="error" x-cloak x-text="error" class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700"></p>
    </form>

    {{-- Exact Breakdown --}}
    <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Required Basic Salary</p>
                <div class="text-3xl font-extrabold text-navy-900 tabular-nums mt-0.5" x-text="result ? fmt(result.basic_salary) : '—'">—</div>
                <p class="text-xs text-slate-500 mt-1" x-show="result">
                    Total Gross: <strong class="text-slate-800" x-text="fmt(result?.gross_pay)"></strong> ·
                    Effective PAYE Rate: <strong class="text-slate-800" x-text="(result?.effective_tax_rate ?? 0) + '%'"></strong>
                </p>
            </div>
            <button type="button" @click="copyBasic()" x-show="result"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 transition">
                <span x-show="!copied">Copy Basic Salary</span>
                <span x-show="copied" x-cloak class="text-emerald-700">Copied!</span>
            </button>
        </div>

        <div x-show="result" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100 text-sm">
            {{-- Employee Payslip Side --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Employee Deductions</div>
                <div class="flex justify-between"><span class="text-slate-600">ZRA PAYE</span><span class="font-semibold tabular-nums" x-text="fmt(result?.paye)"></span></div>
                <div class="flex justify-between"><span class="text-slate-600">NAPSA (5%)</span><span class="font-semibold tabular-nums" x-text="fmt(result?.napsa_employee)"></span></div>
                <div class="flex justify-between"><span class="text-slate-600">NHIMA (1%)</span><span class="font-semibold tabular-nums" x-text="fmt(result?.nhima_employee)"></span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-slate-900">
                    <span>Net Take-Home</span>
                    <span class="tabular-nums text-emerald-700" x-text="fmt(result?.net_pay)"></span>
                </div>
            </div>

            {{-- Employer Total Cost Side --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Employer Statutory Cost</div>
                <div class="flex justify-between"><span class="text-slate-600">Employer NAPSA (5%)</span><span class="font-semibold tabular-nums" x-text="fmt(result?.napsa_employer)"></span></div>
                <div class="flex justify-between"><span class="text-slate-600">Employer NHIMA (1%)</span><span class="font-semibold tabular-nums" x-text="fmt(result?.nhima_employer)"></span></div>
                <div class="flex justify-between"><span class="text-slate-600">SDL (0.5%)</span><span class="font-semibold tabular-nums" x-text="fmt(result?.sdl_employer)"></span></div>
                <div class="flex justify-between"><span class="text-slate-600">WCFCB</span><span class="font-semibold tabular-nums" x-text="fmt(result?.wcfcb_employer)"></span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-navy-900">
                    <span>Total Cost to Company</span>
                    <span class="tabular-nums" x-text="fmt(result?.total_cost_to_company)"></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
