@extends('layouts.app')
@section('title', 'Disciplinary & Warnings — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Disciplinary &amp; warning log</h1>
            <p class="text-sm text-slate-500">Keep a structured audit trail of verbal warnings, written warnings, hearings, and unpaid suspension days.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <select name="employee_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                <option value="">All employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" @selected($selectedEmployeeId === $emp->id)>{{ $emp->full_name }} ({{ $emp->staff_no }})</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Record disciplinary action</h2>
        <form method="POST" action="{{ route('disciplinary.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3">
            @csrf
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Employee *</label>
                <select name="employee_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Select employee…</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected($selectedEmployeeId === $emp->id)>{{ $emp->full_name }} ({{ $emp->staff_no }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Date *</label>
                <input type="date" name="incident_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Action Type *</label>
                <select name="action_type" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach($actionTypes as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Unpaid Susp. Days</label>
                <input type="number" min="0" max="90" name="unpaid_suspension_days" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach($statuses as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Summary *</label>
                <input name="summary" required maxlength="255" placeholder="Short description of issue…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Details (optional)</label>
                <input name="details" maxlength="2000" placeholder="Outcome, witnesses, follow-up date…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-sm font-semibold">Save Record</button>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Summary</th>
                    <th class="px-4 py-3 text-right">Susp. (d)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($records as $rec)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $rec->incident_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $rec->employee?->full_name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $rec->actionLabel() }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            <div>{{ $rec->summary }}</div>
                            @if($rec->details)
                                <div class="text-xs text-slate-400 mt-0.5">{{ $rec->details }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">{{ $rec->unpaid_suspension_days }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('disciplinary.status', $rec) }}">
                                @csrf
                                <select name="status" onchange="this.form.submit()" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                    @foreach($statuses as $k => $v)
                                        <option value="{{ $k }}" @selected($rec->status === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('disciplinary.destroy', $rec) }}" class="inline" data-confirm="Delete this record?">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">No disciplinary records logged yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
