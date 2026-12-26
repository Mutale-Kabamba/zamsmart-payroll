@extends('layouts.platform')

@section('title', 'ERP & Accounting Connectors')

@section('content')
<p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Super Admin Preview</p>
<h1 class="mt-2 text-3xl font-bold text-navy-900">ERP &amp; accounting <span class="font-light text-accent">connectors.</span></h1>
<p class="mt-2 max-w-3xl text-slate-600">Configure GL account mapping presets, test balanced journal exports (Sage Pastel, QuickBooks, Xero, Tally Prime XML, CSV/JSON), and verify HMAC-signed REST webhooks. Uses synthetic sample totals — employer payroll data is never read here.</p>

<div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Left: Create Connector + Connector List --}}
    <div class="lg:col-span-4 space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-3">New Connector</h2>
            <form method="POST" action="{{ route('platform.erp.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Connector Name *</label>
                    <input name="name" required placeholder="e.g. Sage Pastel ZA Preset" class="field text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Provider / Format *</label>
                    <select name="provider" x-data="{ p: 'sage_pastel' }" x-model="p" class="field text-sm">
                        @foreach(\App\Models\ErpConnector::PROVIDERS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Webhook URL <span class="font-normal text-slate-400">(optional, for REST/Zapier)</span></label>
                    <input name="webhook_url" type="url" placeholder="https://erp.example.com/hooks/payroll" class="field text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Webhook Secret <span class="font-normal text-slate-400">(encrypted at rest)</span></label>
                    <input name="webhook_secret" type="password" placeholder="Optional HMAC signing secret" class="field text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-slate-700">
                    <input type="checkbox" name="split_by_department" value="1" class="rounded border-slate-300">
                    <span>Split journal lines by department / cost centre</span>
                </label>
                <button type="submit" class="btn btn-primary w-full">+ Create Connector</button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                Configured Connectors ({{ $connectors->count() }})
            </div>
            @if($connectors->isEmpty())
                <div class="p-5 text-xs text-slate-500 text-center">No connectors yet. Create one above to configure GL mappings and test exports.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($connectors as $c)
                        <a href="{{ route('platform.erp.index', ['connector' => $c->id]) }}"
                           class="block px-4 py-3 transition {{ $selected && $selected->id === $c->id ? 'bg-sky-50 border-l-4 border-accent' : 'hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-navy-900 truncate">{{ $c->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $c->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $c->providerLabel() }} · {{ $c->logs_count }} logs</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Selected Connector Mapping, Preview & Exports --}}
    <div class="lg:col-span-8 space-y-6">
        @if($selected)
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-navy-900">{{ $selected->name }}</h2>
                        <p class="text-xs text-slate-500">{{ $selected->providerLabel() }} @if($selected->split_by_department) · Cost-centre split ON @endif</p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <a href="{{ route('platform.erp.export', [$selected, 'csv']) }}" class="btn btn-ghost py-1.5 px-3 text-xs">CSV Sample</a>
                        <a href="{{ route('platform.erp.export', [$selected, 'xml']) }}" class="btn btn-ghost py-1.5 px-3 text-xs">Tally XML</a>
                        <a href="{{ route('platform.erp.export', [$selected, 'json']) }}" class="btn btn-ghost py-1.5 px-3 text-xs">JSON</a>
                        <form method="POST" action="{{ route('platform.erp.toggle', $selected) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-ghost py-1.5 px-3 text-xs">{{ $selected->is_active ? 'Pause' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('platform.erp.destroy', $selected) }}" class="inline" onsubmit="return confirm('Delete this connector?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger py-1.5 px-3 text-xs">Delete</button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('platform.erp.mappings', $selected) }}" class="space-y-4">
                    @csrf @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Webhook URL</label>
                            <input name="webhook_url" type="url" value="{{ old('webhook_url', $selected->webhook_url) }}" placeholder="https://..." class="field text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Rotate Webhook Secret <span class="font-normal text-slate-400">(leave blank to keep)</span></label>
                            <input name="webhook_secret" type="password" placeholder="••••••••" class="field text-xs">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="split_by_department" value="1" @checked($selected->split_by_department) class="rounded border-slate-300">
                        Split journal lines by Department / Cost Centre
                    </label>

                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2">Payroll Bucket</th>
                                    <th class="px-3 py-2">GL Code</th>
                                    <th class="px-3 py-2">Account Name</th>
                                    <th class="px-3 py-2">Side</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach(array_merge($defaults, $selected->account_mappings ?? []) as $key => $row)
                                    <tr>
                                        <td class="px-3 py-1.5 font-mono text-[11px] text-slate-600">{{ $key }}</td>
                                        <td class="px-3 py-1.5">
                                            <input name="mappings[{{ $key }}][code]" value="{{ $row['code'] }}" required class="w-24 rounded border border-slate-300 px-2 py-1 text-xs">
                                        </td>
                                        <td class="px-3 py-1.5">
                                            <input name="mappings[{{ $key }}][name]" value="{{ $row['name'] }}" required class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                        </td>
                                        <td class="px-3 py-1.5">
                                            <select name="mappings[{{ $key }}][type]" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                                <option value="debit" @selected(($row['type'] ?? 'debit') === 'debit')>Debit (Dr)</option>
                                                <option value="credit" @selected(($row['type'] ?? 'debit') === 'credit')>Credit (Cr)</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn btn-primary text-xs">Save GL Mappings</button>
                    </div>
                </form>

                @if($selected->webhook_url)
                    <form method="POST" action="{{ route('platform.erp.test-webhook', $selected) }}" class="pt-3 border-t border-slate-100">
                        @csrf
                        <button type="submit" class="btn btn-accent text-xs">Send Signed Webhook Test →</button>
                    </form>
                @endif
            </div>

            {{-- Balanced Sample Preview --}}
            @if($preview)
                <div class="bg-white rounded-xl border border-slate-200 p-6">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="text-sm font-bold text-slate-900">Balanced Sample Journal Preview ({{ $preview['period'] }})</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $preview['balanced'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $preview['balanced'] ? 'Balanced (Dr = Cr)' : 'Out of Balance' }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-3 py-2">Code</th>
                                    <th class="px-3 py-2">Account</th>
                                    <th class="px-3 py-2 text-right">Debit (K)</th>
                                    <th class="px-3 py-2 text-right">Credit (K)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($preview['lines'] as $l)
                                    <tr>
                                        <td class="px-3 py-1.5 font-mono text-slate-600">{{ $l['account_code'] }}</td>
                                        <td class="px-3 py-1.5 text-slate-800">{{ $l['account_name'] }}</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums">{{ $l['debit'] > 0 ? number_format($l['debit'], 2) : '—' }}</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums">{{ $l['credit'] > 0 ? number_format($l['credit'], 2) : '—' }}</td>
                                    </tr>
                                @endforeach
                                <tr class="bg-slate-50 font-bold text-navy-900">
                                    <td colspan="2" class="px-3 py-2">Totals</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($preview['total_debits'], 2) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($preview['total_credits'], 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif

        {{-- Posting / Test Log --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Recent Export &amp; Webhook Logs</h3>
            @if($logs->isEmpty())
                <p class="text-xs text-slate-500">No exports or webhook tests recorded yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2">Connector</th>
                                <th class="px-3 py-2">Action / Format</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2 text-right">Dr / Cr (K)</th>
                                <th class="px-3 py-2">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($logs as $log)
                                <tr>
                                    <td class="px-3 py-1.5 font-semibold text-slate-900">{{ $log->connector?->name ?? '—' }}</td>
                                    <td class="px-3 py-1.5">{{ ucfirst(str_replace('_', ' ', $log->action)) }} · <span class="uppercase font-mono">{{ $log->format }}</span></td>
                                    <td class="px-3 py-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ ucfirst($log->status) }}{{ $log->response_code ? " ({$log->response_code})" : '' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ number_format($log->total_debits, 2) }}</td>
                                    <td class="px-3 py-1.5 text-slate-500">{{ $log->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
