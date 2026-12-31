@extends('layouts.app')
@section('title', 'Piece Work & Output Logs — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Piece work &amp; output logs</h1>
            <p class="text-sm text-slate-500">Record verified units completed. Approved logs roll automatically into monthly payroll for PAYE, NAPSA (5%), and NHIMA (1%).</p>
        </div>
        <form method="GET" action="{{ route('piece-work.index') }}" class="flex items-center gap-2">
            <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" aria-label="Month" />
        </form>
    </div>

    @error('piece_work')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
    @enderror

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Entries ({{ $period }})</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totals['entries'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pending Approval</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">K {{ number_format($totals['pending'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Approved / Paid</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">K {{ number_format($totals['approved'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Hours Logged</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totals['hours'], 1) }} h</div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-bold text-slate-900 mb-4">Log piece work</h2>
        <form method="POST" action="{{ route('piece-work.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Employee *</label>
                <select name="employee_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" required>
                    <option value="">Select worker…</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}">
                            {{ $emp->full_name }} ({{ $emp->staff_no }})
                            @if ($emp->activeContract?->isPieceRate() || $emp->pay_basis === 'piece_rate') — Piece Rate @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Date *</label>
                <input type="date" name="work_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit</label>
                <input type="text" name="unit_label" placeholder="crate / bag / brick" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity *</label>
                <input type="number" step="0.01" min="0.01" name="quantity" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rate / Unit (K)</label>
                <input type="number" step="0.01" min="0" name="rate_per_unit" placeholder="Contract default" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hours Worked</label>
                <input type="number" step="0.25" min="0" max="24" name="hours_worked" placeholder="e.g. 8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Notes (optional)</label>
                <input type="text" name="notes" maxlength="255" placeholder="Site, batch, supervisor note…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div class="sm:col-span-1 flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="auto_approve" value="1" class="rounded border-slate-300" />
                    <span>Auto-approve</span>
                </label>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save Log</button>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-bold text-slate-900 mb-2">Bulk CSV Upload</h2>
        <p class="text-xs text-slate-500 mb-3">Upload columns: <code>staff_no, work_date, unit_label, quantity, rate_per_unit, hours_worked, notes</code></p>
        <form method="POST" action="{{ route('piece-work.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            @csrf
            <input type="file" name="csv_file" accept=".csv,.txt" required class="text-xs text-slate-700" />
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Import CSV</button>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Output</th>
                    <th class="px-4 py-3 text-right">Rate (K)</th>
                    <th class="px-4 py-3 text-right">Total (K)</th>
                    <th class="px-4 py-3 text-right">Eff. / hr</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $log->work_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $log->employee?->full_name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ number_format($log->quantity, 2) }} {{ $log->unit_label }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ number_format($log->rate_per_unit, 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format($log->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-slate-600">
                            @if ($eff = $log->effectiveHourlyRate())
                                K {{ number_format($eff, 2) }}/h
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ match($log->status) { 'approved' => 'bg-emerald-50 text-emerald-700', 'paid' => 'bg-sky-50 text-sky-700', 'rejected' => 'bg-rose-50 text-rose-700', default => 'bg-amber-50 text-amber-700' } }}">
                                {{ \App\Models\PieceWorkLog::STATUSES[$log->status] ?? ucfirst($log->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            @if ($log->status === 'pending')
                                <form method="POST" action="{{ route('piece-work.decide', $log) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="approve" />
                                    <button type="submit" class="text-xs font-semibold text-teal-700 hover:underline">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('piece-work.decide', $log) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="reject" />
                                    <button type="submit" class="text-xs font-semibold text-slate-500 hover:underline">Reject</button>
                                </form>
                            @endif
                            @if ($log->status !== 'paid')
                                <form method="POST" action="{{ route('piece-work.destroy', $log) }}" class="inline" data-confirm="Delete this piece-work log?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8"><x-ui.empty-state icon="payroll" title="No piece-work logs for {{ $period }}." compact>Log daily or weekly units completed above — approved logs roll straight into payroll.</x-ui.empty-state></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
