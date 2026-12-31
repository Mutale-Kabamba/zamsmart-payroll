@extends('layouts.app')
@section('title', 'Cost Pivot Summary — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Cost Pivot Summary ({{ $run->period }})</h1>
            <p class="text-sm text-slate-500">Grouped payroll cost breakdown across departments, branches, cost centres, or projects.</p>
        </div>
        <div class="flex gap-2">
            @foreach (['department' => 'Department', 'branch' => 'Branch', 'cost_centre' => 'Cost Centre', 'project' => 'Project'] as $key => $label)
                <a href="{{ route('reports.pivot', [$run, 'group_by' => $key]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $groupBy === $key ? 'bg-teal-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $groupBy)) }}</th>
                    <th class="px-3 py-3 text-right">Headcount</th>
                    <th class="px-3 py-3 text-right">Basic (ZMW)</th>
                    <th class="px-3 py-3 text-right">Gross (ZMW)</th>
                    <th class="px-3 py-3 text-right">PAYE</th>
                    <th class="px-3 py-3 text-right">NAPSA (Tot)</th>
                    <th class="px-3 py-3 text-right">NHIMA (Tot)</th>
                    <th class="px-4 py-3 text-right">Net Pay (ZMW)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($groups as $label => $g)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $label }}</td>
                        <td class="px-3 py-2.5 text-right">{{ $g['headcount'] }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($g['basic'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($g['gross'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($g['paye'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($g['napsa'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($g['nhima'], 2) }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold text-teal-700">{{ number_format($g['net'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
