@extends('layouts.app')

@section('title', 'Pay Components — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
    <h1 class="text-2xl font-bold text-slate-900">Pay Components Catalog</h1>
    <p class="text-sm text-slate-500">Earnings and deductions powering the Payroll Adjustment Drawer and employee contracts.</p>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6">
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
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white font-semibold">+ Add Component</button>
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
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $comp->category === 'earning' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ ucfirst($comp->category) }}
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
@endsection
