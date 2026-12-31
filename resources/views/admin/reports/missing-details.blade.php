@extends('layouts.app')
@section('title', 'Missing Employee Details — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Missing Employee Details</h1>
            <p class="text-sm text-slate-500">Fix missing TPIN, NAPSA SSN, NHIMA #, Date of Birth, or payout details before uploading ZRA, NAPSA, or NHIMA portal CSVs.</p>
        </div>
        <a href="{{ route('accounting.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back to Accounting</a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <div class="px-4 py-3 border-b border-slate-100 text-sm font-semibold text-slate-800">
            {{ $gaps->count() }} of {{ $totalActive }} active employee(s) missing statutory or bank fields
        </div>
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Staff No</th>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Missing Fields</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($gaps as $row)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $row['employee']->staff_no }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $row['employee']->full_name }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($row['missing'] as $field)
                                    <span class="rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-800">{{ $field }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employees.edit', $row['employee']) }}" class="text-xs font-semibold text-teal-700 hover:underline">Update &rarr;</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-emerald-700 font-semibold">All active employees have complete statutory &amp; payout details!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
