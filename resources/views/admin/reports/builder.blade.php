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
                <div class="flex flex-wrap items-center gap-2">
                    <input name="name" placeholder="Layout name to save…" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" formaction="{{ route('reports.builder.save') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Save Layout</button>
                    <button type="submit" class="rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-5 py-2 text-sm font-semibold">Export Custom CSV</button>
                </div>
            </div>
        </form>
    </div>

    @if (($savedReports ?? collect())->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-bold text-slate-900 mb-3">My Saved Reports</h2>
            <div class="divide-y divide-slate-100">
                @foreach ($savedReports as $rep)
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $rep->name }}</span>
                            <span class="text-xs text-slate-500 ml-2">{{ count($rep->fields ?? []) }} columns</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($runs->isNotEmpty())
                                <form method="POST" action="{{ route('reports.builder.export') }}" class="inline flex items-center gap-1.5">
                                    @csrf
                                    <select name="payroll_run_id" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                        @foreach ($runs as $r)
                                            <option value="{{ $r->id }}">{{ $r->period }}</option>
                                        @endforeach
                                    </select>
                                    @foreach (($rep->fields ?? []) as $f)
                                        <input type="hidden" name="fields[]" value="{{ $f }}">
                                    @endforeach
                                    @foreach (($rep->filters ?? []) as $fk => $fv)
                                        @if (filled($fv))
                                            <input type="hidden" name="{{ $fk }}" value="{{ $fv }}">
                                        @endif
                                    @endforeach
                                    @if ($rep->include_header)
                                        <input type="hidden" name="include_header" value="1">
                                    @endif
                                    <button type="submit" class="rounded border border-teal-300 bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800 hover:bg-teal-100">↓ Export CSV</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('reports.builder.delete', $rep) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
