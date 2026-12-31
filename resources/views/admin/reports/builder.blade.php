@extends('layouts.app')
@section('title', 'Custom Report Builder — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Custom Report Builder</h1>
        <p class="text-sm text-slate-500">Pick columns, customize headers (supports <code>{MONTH}</code>, <code>{YEAR}</code>, <code>{PERIOD}</code>), filter by department/branch/cost centre, and export CSV with or without a header row.</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <form method="POST" action="{{ route('reports.builder.export') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payroll Run *</label>
                    <select name="payroll_run_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" required>
                        @foreach ($runs as $run)
                            <option value="{{ $run->id }}">{{ $run->period }} ({{ ucfirst($run->status) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Department</label>
                    <input name="department" placeholder="All" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Branch</label>
                    <input name="branch" placeholder="All" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cost Centre</label>
                    <input name="cost_centre" placeholder="All" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Type</label>
                    <select name="contract_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach (\App\Models\EmployeeContract::CONTRACT_TYPES as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <div class="text-xs font-semibold text-slate-700 mb-2">Select Columns to Include *</div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    @foreach ($fields as $key => $label)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="fields[]" value="{{ $key }}" @checked(in_array($key, ['staff_no', 'full_name', 'department', 'bank_name', 'bank_account_no', 'gross_pay', 'net_pay'], true)) class="rounded border-slate-300">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="include_header" value="1" checked class="rounded border-slate-300">
                    <span>Include heading row in CSV export</span>
                </label>
                <button type="submit" class="rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-5 py-2 text-sm font-semibold">Export Custom CSV</button>
            </div>
        </form>
    </div>
</div>
@endsection
