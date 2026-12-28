@extends('layouts.app')
@section('title', 'Health Insurance & Pension Schemes — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Extra Health Insurance &amp; Pension Schemes</h1>
        <p class="text-sm text-slate-500">Mandatory <strong>NAPSA</strong> and <strong>NHIMA</strong> run automatically for every employer. Add optional private health or pension schemes here (available on all plans).</p>
    </div>
    <a href="{{ route('settings.index') }}" class="text-sm font-semibold text-slate-600 hover:text-navy-900">← Back to Settings</a>
</div>

{{-- Quick-add Zambian Providers --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-sm font-bold text-slate-900">Quick-Add Common Zambian Providers</h2>
    <p class="text-xs text-slate-500 mb-3">One click adds a starting template — you can review rates and enroll employees immediately.</p>
    <div class="flex flex-wrap gap-2">
        @foreach($quickProviders as $idx => $p)
            <form method="POST" action="{{ route('settings.benefits.quick-add') }}">
                @csrf
                <input type="hidden" name="provider_index" value="{{ $idx }}">
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:border-accent hover:bg-sky-50 text-xs font-semibold text-slate-700 transition">
                    + {{ $p['name'] }}
                </button>
            </form>
        @endforeach
    </div>
</div>

{{-- Create Custom Scheme --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-4">Add Custom Scheme</h2>
    <form method="POST" action="{{ route('settings.benefits.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-xs">
        @csrf
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Type *</label>
            <select name="type" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                @foreach(\App\Models\BenefitScheme::TYPES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <label class="block font-semibold text-slate-700 mb-1">Scheme Name *</label>
            <input name="name" required placeholder="e.g. Madison Health Gold" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Provider Name</label>
            <input name="provider_name" placeholder="e.g. Madison Health" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Policy No.</label>
            <input name="policy_number" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-4">
            <label class="block font-semibold text-slate-700 mb-1">Calculation Basis *</label>
            <select name="calculation_type" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                @foreach(\App\Models\BenefitScheme::CALCULATION_TYPES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Employee Share *</label>
            <input type="number" step="0.01" min="0" name="employee_rate" required value="5" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Employer Share</label>
            <input type="number" step="0.01" min="0" name="employer_rate" value="0" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Monthly Ceiling (ZMW)</label>
            <input type="number" step="0.01" min="0" name="monthly_ceiling" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white font-semibold">+ Add Scheme</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="requires_consent" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Require signed ECA s.68 consent</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="tax_deductible" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Pre-tax pension (reduces PAYE)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="zra_approved_confirmed" value="1" class="rounded border-slate-300 text-teal-600">
                <span>I confirm this is a <strong>ZRA-approved</strong> pension scheme</span>
            </label>
        </div>
        <p class="md:col-span-12 text-[11px] text-slate-400">Note: Only the employee's deduction is printed on the PDF payslip. The employer's share is tracked in payroll cost totals and provider remittance exports.</p>
    </form>
</div>

{{-- Active Schemes Table --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto mb-6">
    <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Scheme</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Employee / Employer</th>
                <th class="px-4 py-3">Tax</th>
                <th class="px-4 py-3">Enrolled</th>
                <th class="px-4 py-3 text-right">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($schemes as $scheme)
                <tr class="{{ $scheme->is_active ? '' : 'opacity-50' }}">
                    <td class="px-4 py-3">
                        <span class="font-semibold text-slate-900">{{ $scheme->name }}</span>
                        @if($scheme->provider_name)<span class="block text-slate-500">{{ $scheme->provider_name }}@if($scheme->policy_number) · {{ $scheme->policy_number }}@endif</span>@endif
                    </td>
                    <td class="px-4 py-3">{{ $scheme->typeLabel() }}</td>
                    <td class="px-4 py-3 tabular-nums">
                        @if($scheme->calculation_type === 'fixed')
                            K{{ number_format($scheme->employee_rate, 2) }} / K{{ number_format($scheme->employer_rate, 2) }}
                        @else
                            {{ rtrim(rtrim(number_format($scheme->employee_rate, 2), '0'), '.') }}% / {{ rtrim(rtrim(number_format($scheme->employer_rate, 2), '0'), '.') }}% ({{ $scheme->calculation_type === 'percentage_gross' ? 'gross' : 'basic' }})
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($scheme->tax_deductible && $scheme->zra_approved_confirmed)
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Pre-tax (ZRA-approved)</span>
                        @else
                            <span class="text-slate-500">Post-tax</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 tabular-nums">{{ $scheme->enrollments_count }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('settings.benefits.toggle', $scheme) }}" class="inline">
                            @csrf @method('PATCH')
                            <button class="px-2.5 py-0.5 rounded text-[11px] font-semibold {{ $scheme->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $scheme->is_active ? 'Active' : 'Archived' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No extra health insurance or pension schemes added yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Enroll Employee --}}
@if($schemes->where('is_active', true)->isNotEmpty())
<div class="bg-white rounded-xl border border-slate-200 p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Enroll Employee in a Scheme</h2>
    <form method="POST" action="{{ route('settings.benefits.enroll') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-xs mb-5">
        @csrf
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Employee *</label>
            <select name="employee_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->staff_no }} — {{ $emp->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Scheme *</label>
            <select name="benefit_scheme_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                @foreach($schemes->where('is_active', true) as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Member No.</label>
            <input name="member_number" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2 flex items-end pb-2">
            <label class="inline-flex items-center gap-1.5 text-slate-700">
                <input type="checkbox" name="consent_signed" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Consent signed</span>
            </label>
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">Enroll</button>
        </div>
    </form>

    @if($enrollments->where('is_active', true)->isNotEmpty())
        <ul class="divide-y divide-slate-100 text-xs">
            @foreach($enrollments->where('is_active', true) as $en)
                <li class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <span>
                        <strong class="text-slate-900">{{ $en->employee?->full_name }}</strong>
                        · {{ $en->scheme?->name }}
                        @if($en->member_number) · Member #{{ $en->member_number }} @endif
                        @if(! $en->consent_signed) <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">No ECA s.68 consent</span> @endif
                    </span>
                    <form method="POST" action="{{ route('settings.benefits.unenroll', $en) }}">
                        @csrf @method('DELETE')
                        <button class="text-rose-600 hover:underline font-semibold">Remove</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endif
@endsection
