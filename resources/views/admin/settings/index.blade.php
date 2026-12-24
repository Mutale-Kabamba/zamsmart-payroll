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
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA PAYE Monthly Bands (JSON)</label>
                <textarea name="paye_bands_json" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">{{ json_encode($activeRule->paye_bands, JSON_PRETTY_PRINT) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Minimum Wages by Category (JSON)</label>
                <textarea name="minimum_wages_json" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">{{ json_encode($activeRule->minimum_wages, JSON_PRETTY_PRINT) }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Update Statutory Rules</button>
        </form>
    </div>
    @endif
</div>
@endsection
