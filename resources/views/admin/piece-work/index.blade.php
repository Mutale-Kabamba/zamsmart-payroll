<x-layouts.admin title="Piece Work Logs">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-ink">Piece Work &amp; Output Logs</h1>
                <p class="text-sm text-ink/60">Record verified units completed. Approved logs roll into monthly payroll for PAYE, NAPSA (5%), and NHIMA (1%).</p>
            </div>
            <form method="GET" action="{{ route('piece-work.index') }}" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input text-sm" />
                <button type="submit" class="btn-secondary text-sm">Filter</button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="card p-4">
                <div class="text-xs text-ink/60 uppercase tracking-wide">Entries</div>
                <div class="text-2xl font-semibold mt-1">{{ $totals['entries'] }}</div>
            </div>
            <div class="card p-4">
                <div class="text-xs text-ink/60 uppercase tracking-wide">Pending Approval</div>
                <div class="text-2xl font-semibold mt-1 text-amber-600">K {{ number_format($totals['pending'], 2) }}</div>
            </div>
            <div class="card p-4">
                <div class="text-xs text-ink/60 uppercase tracking-wide">Approved / Paid</div>
                <div class="text-2xl font-semibold mt-1 text-emerald-600">K {{ number_format($totals['approved'], 2) }}</div>
            </div>
            <div class="card p-4">
                <div class="text-xs text-ink/60 uppercase tracking-wide">Hours Logged</div>
                <div class="text-2xl font-semibold mt-1">{{ number_format($totals['hours'], 1) }} h</div>
            </div>
        </div>

        <div class="card p-5">
            <h2 class="font-semibold text-base mb-4">Log Piece Work</h2>
            <form method="POST" action="{{ route('piece-work.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3">
                @csrf
                <div class="sm:col-span-2">
                    <label class="label">Employee</label>
                    <select name="employee_id" class="input w-full" required>
                        <option value="">Select worker…</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->full_name }} ({{ $emp->staff_no }})
                                @if ($emp->activeContract?->isPieceRate()) — Piece Rate @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Date</label>
                    <input type="date" name="work_date" value="{{ now()->toDateString() }}" class="input w-full" required />
                </div>
                <div>
                    <label class="label">Unit</label>
                    <input type="text" name="unit_label" placeholder="crate / bag / brick" class="input w-full" />
                </div>
                <div>
                    <label class="label">Quantity</label>
                    <input type="number" step="0.01" min="0.01" name="quantity" class="input w-full" required />
                </div>
                <div>
                    <label class="label">Rate / Unit (K)</label>
                    <input type="number" step="0.01" min="0" name="rate_per_unit" placeholder="Default" class="input w-full" />
                </div>
                <div>
                    <label class="label">Hours Worked</label>
                    <input type="number" step="0.25" min="0" max="24" name="hours_worked" placeholder="e.g. 8" class="input w-full" />
                </div>
                <div class="sm:col-span-3">
                    <label class="label">Notes (optional)</label>
                    <input type="text" name="notes" maxlength="255" placeholder="Batch, site, supervisor note…" class="input w-full" />
                </div>
                <div class="sm:col-span-2 flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-ink/80">
                        <input type="checkbox" name="auto_approve" value="1" class="rounded border-line" />
                        <span>Approve immediately (when dual approval is off)</span>
                    </label>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary w-full">Save Log</button>
                </div>
            </form>
        </div>

        <div class="card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line text-left text-xs uppercase text-ink/60">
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
                <tbody class="divide-y divide-line">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->work_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $log->employee?->full_name }}</td>
                            <td class="px-4 py-3">{{ number_format($log->quantity, 2) }} {{ $log->unit_label }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($log->rate_per_unit, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ number_format($log->total_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($eff = $log->effectiveHourlyRate())
                                    K {{ number_format($eff, 2) }}/h
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge">{{ \App\Models\PieceWorkLog::STATUSES[$log->status] ?? ucfirst($log->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                @if ($log->status === 'pending')
                                    <form method="POST" action="{{ route('piece-work.decide', $log) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="approve" />
                                        <button type="submit" class="btn-secondary text-xs">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('piece-work.decide', $log) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="reject" />
                                        <button type="submit" class="btn-secondary text-xs text-rose-600">Reject</button>
                                    </form>
                                @endif
                                @if ($log->status !== 'paid')
                                    <form method="POST" action="{{ route('piece-work.destroy', $log) }}" class="inline" onsubmit="return confirm('Delete this piece-work log?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-ink/50 hover:text-rose-600 px-1">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-ink/50">No piece-work logs recorded for {{ $period }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
