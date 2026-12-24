@extends('layouts.app')
@section('title', 'Statutory & Company Settings — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Company & Zambia Statutory Rules</h1>
    <p class="text-sm text-slate-500">All tax bands, NAPSA ceilings, NHIMA rates, and minimum wages are data-driven so budget updates never require code changes.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Company Profile</h2>
        <form method="POST" action="{{ route('settings.company.update') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Company Name</label>
                <input name="name" value="{{ old('name', $company->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA TPIN</label>
                    <input name="tpin" value="{{ old('tpin', $company->tpin) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Employer No</label>
                    <input name="napsa_employer_no" value="{{ old('napsa_employer_no', $company->napsa_employer_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Employer No</label>
                    <input name="nhima_employer_no" value="{{ old('nhima_employer_no', $company->nhima_employer_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Day (1-31)</label>
                    <input name="pay_day" type="number" min="1" max="31" value="{{ old('pay_day', $company->pay_day) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WCFCB Rate (e.g. 0.015)</label>
                    <input name="wcfcb_rate" type="number" step="0.0001" value="{{ old('wcfcb_rate', $company->wcfcb_rate) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="sdl_applicable" value="1" @checked($company->sdl_applicable)>
                        <span>Apply 0.5% SDL (Employer)</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                <input name="address" value="{{ old('address', $company->address) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save Company Profile</button>
        </form>
    </div>

    @if($activeRule)
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Active Statutory Rules ({{ $activeRule->effective_from->format('d M Y') }}+)</h2>
        <form method="POST" action="{{ route('settings.statutory.update', $activeRule) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Version Name</label>
                <input name="name" value="{{ $activeRule->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Emp / Er Rate</label>
                    <div class="flex gap-2">
                        <input name="napsa_employee_rate" type="number" step="0.001" value="{{ $activeRule->napsa_employee_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="napsa_employer_rate" type="number" step="0.001" value="{{ $activeRule->napsa_employer_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Ceiling / Max Contrib</label>
                    <div class="flex gap-2">
                        <input name="napsa_insurable_ceiling" type="number" step="0.01" value="{{ $activeRule->napsa_insurable_ceiling }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="napsa_max_employee_contribution" type="number" step="0.01" value="{{ $activeRule->napsa_max_employee_contribution }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Emp / Er Rate</label>
                    <div class="flex gap-2">
                        <input name="nhima_employee_rate" type="number" step="0.001" value="{{ $activeRule->nhima_employee_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="nhima_employer_rate" type="number" step="0.001" value="{{ $activeRule->nhima_employer_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SDL Rate</label>
                    <input name="sdl_rate" type="number" step="0.001" value="{{ $activeRule->sdl_rate }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
            </div>
            @php
                $payeBandsUi = collect($activeRule->paye_bands ?? [])->map(fn ($b) => [
                    'min' => (float) ($b['min'] ?? 0),
                    'max' => isset($b['max']) && $b['max'] !== null ? (float) $b['max'] : '',
                    'rate_percent' => round(((float) ($b['rate'] ?? 0)) * 100, 2),
                ])->values()->all();

                $minWagesUi = collect($activeRule->minimum_wages ?? [])->map(fn ($amt, $cat) => [
                    'category' => (string) $cat,
                    'amount' => (float) $amt,
                ])->values()->all();
            @endphp

            <div x-data="statutoryEditors({
                    bands: @js($payeBandsUi),
                    wages: @js($minWagesUi)
                })" class="space-y-4 pt-1">

                {{-- ZRA PAYE Monthly Bands Editor --}}
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-800">ZRA PAYE Monthly Tax Bands</label>
                            <p class="text-[11px] text-slate-500">Leave "To (ZMW)" blank for the top open-ended bracket.</p>
                        </div>
                        <button type="button" @click="addBand()" class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-[11px] font-semibold">
                            + Add Band
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 text-[10px] font-semibold uppercase text-slate-500 px-1">
                            <div class="col-span-4">From (ZMW)</div>
                            <div class="col-span-4">To (ZMW)</div>
                            <div class="col-span-3">Rate (%)</div>
                            <div class="col-span-1"></div>
                        </div>

                        <template x-for="(band, idx) in bands" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <div class="col-span-4">
                                    <input type="number" step="0.01" min="0" required
                                        :name="`paye_bands[${idx}][min]`"
                                        x-model="band.min"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-4">
                                    <input type="number" step="0.01" min="0"
                                        :name="`paye_bands[${idx}][max]`"
                                        x-model="band.max"
                                        placeholder="No limit"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-3 relative">
                                    <input type="number" step="0.01" min="0" max="100" required
                                        :name="`paye_bands[${idx}][rate_percent]`"
                                        x-model="band.rate_percent"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 pr-6 text-xs tabular-nums">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] text-slate-400">%</span>
                                </div>
                                <div class="col-span-1 text-right">
                                    <button type="button" @click="bands.splice(idx, 1)" :disabled="bands.length <= 1"
                                        class="p-1 text-slate-400 hover:text-rose-600 disabled:opacity-30 text-xs" title="Remove band">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Minimum Wages by Category Editor --}}
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-800">Minimum Wages by Job Category</label>
                            <p class="text-[11px] text-slate-500">Used by Smart Anomaly Checks to flag salaries below statutory floors.</p>
                        </div>
                        <button type="button" @click="addWage()" class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-[11px] font-semibold">
                            + Add Category
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 text-[10px] font-semibold uppercase text-slate-500 px-1">
                            <div class="col-span-6">Job Category</div>
                            <div class="col-span-5">Monthly Floor (ZMW)</div>
                            <div class="col-span-1"></div>
                        </div>

                        <template x-if="wages.length === 0">
                            <div class="text-center text-xs text-slate-400 py-2 border border-dashed border-slate-300 rounded-lg">No minimum wage floors configured.</div>
                        </template>

                        <template x-for="(wage, idx) in wages" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <div class="col-span-6">
                                    <input type="text" required
                                        :name="`minimum_wages[${idx}][category]`"
                                        x-model="wage.category"
                                        placeholder="e.g. general, skilled"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="col-span-5">
                                    <input type="number" step="0.01" min="0" required
                                        :name="`minimum_wages[${idx}][amount]`"
                                        x-model="wage.amount"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-1 text-right">
                                    <button type="button" @click="wages.splice(idx, 1)"
                                        class="p-1 text-slate-400 hover:text-rose-600 text-xs" title="Remove category">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Update Statutory Rules</button>
        </form>
    </div>
    @endif
</div>

<script>
function statutoryEditors(cfg) {
    return {
        bands: cfg.bands || [],
        wages: cfg.wages || [],
        addBand() {
            const last = this.bands[this.bands.length - 1];
            const nextMin = last && last.max !== '' && last.max !== null ? Number(last.max) : (last ? Number(last.min || 0) + 1000 : 0);
            this.bands.push({ min: nextMin, max: '', rate_percent: 0 });
        },
        addWage() {
            this.wages.push({ category: '', amount: 0 });
        },
    };
}
</script>

{{-- Pay Components Catalog --}}
<div class="mt-6 bg-white rounded-xl border border-slate-200 p-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Pay Components Catalog (Earnings & Deductions)</h2>
            <p class="text-xs text-slate-500">These items power the dynamic "+ Add Earning" and "+ Add Deduction" selectors in the Payroll Adjustment Drawer.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.components.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
        @csrf
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Component Name *</label>
            <input name="name" required placeholder="e.g. Responsibility Allowance" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Category *</label>
            <select name="category" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                <option value="earning">Earning</option>
                <option value="deduction">Deduction</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Calculation Mode *</label>
            <select name="calculation_type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                <option value="fixed">Fixed Amount (ZMW)</option>
                <option value="percentage_basic">% of Basic Salary</option>
                <option value="percentage_gross">% of Gross Pay</option>
                <option value="rate_x_qty">Rate × Quantity</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Default Value</label>
            <input name="default_value" type="number" step="0.01" min="0" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">+ Add Component</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_taxable" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Taxable (ZRA PAYE — for earnings)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_pro_rata" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Pro-rata on unpaid leave</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="requires_consent" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Requires ECA s.68 consent (for deductions)</span>
            </label>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Code</th>
                    <th class="px-3 py-2">Name</th>
                    <th class="px-3 py-2">Category</th>
                    <th class="px-3 py-2">Basis</th>
                    <th class="px-3 py-2 text-right">Default</th>
                    <th class="px-3 py-2">Flags</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($payComponents as $comp)
                    <tr class="{{ $comp->is_active ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2 font-mono text-[11px] text-slate-600">{{ $comp->code }}</td>
                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $comp->name }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $comp->category === 'earning' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $comp->category }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-slate-600">{{ str_replace('_', ' ', ucfirst($comp->calculation_type)) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ str_starts_with($comp->calculation_type, 'percentage_') ? number_format($comp->default_value, 1).'%' : 'K '.number_format($comp->default_value, 2) }}
                        </td>
                        <td class="px-3 py-2 space-x-1">
                            @if($comp->category === 'earning')
                                <span class="px-1.5 py-0.5 rounded text-[10px] {{ $comp->is_taxable ? 'bg-slate-100 text-slate-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $comp->is_taxable ? 'Taxable' : 'Non-Taxable' }}
                                </span>
                                @if($comp->is_pro_rata)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-50 text-amber-700">Pro-rata</span>
                                @endif
                            @else
                                @if($comp->requires_consent)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-50 text-amber-700">ECA s.68</span>
                                @endif
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.components.toggle', $comp) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $comp->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $comp->is_active ? 'Active' : 'Archived' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Employee Document Requirements Catalog --}}
<div id="document-requirements" class="mt-6 bg-white rounded-xl border border-slate-200 p-6">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">Employee Document Requirements (Upload Prompts)</h2>
        <p class="text-xs text-slate-500">Documents marked <strong>Required</strong> are automatically prompted whenever HR creates a new employee, and all active templates appear in the Prompt Employee selector.</p>
    </div>

    <form method="POST" action="{{ route('settings.document-requirements.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
        @csrf
        <div class="md:col-span-4">
            <label class="block font-semibold text-slate-700 mb-1">Document Name *</label>
            <input name="name" required placeholder="e.g. Police Clearance Certificate" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-6">
            <label class="block font-semibold text-slate-700 mb-1">Instructions for Employee</label>
            <input name="description" placeholder="e.g. Upload a clear scanned PDF issued within the last 6 months." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">+ Add Template</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_required" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Required for onboarding (auto-assigned to new employees)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="has_expiry" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Tracks expiry date (e.g. Work Permit, Licence)</span>
            </label>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Document</th>
                    <th class="px-3 py-2">Instructions</th>
                    <th class="px-3 py-2">Rules</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($documentRequirements as $req)
                    <tr class="{{ $req->is_active ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $req->name }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $req->description ?: '—' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap space-x-1">
                            @if($req->is_required)
                                <span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 text-[10px] font-semibold">Required</span>
                            @else
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">Optional</span>
                            @endif
                            @if($req->has_expiry)
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">Has Expiry</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.document-requirements.toggle', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $req->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $req->is_active ? 'Active' : 'Archived' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
