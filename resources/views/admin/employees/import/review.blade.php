@extends('layouts.app')
@section('title', 'Review import — ZamSmart Payroll')

@php
    $rows = collect($report['rows']);
    $withProblems = $rows->filter(fn ($r) => $r['errors'] !== []);
    $total = $rows->count();
    $preferredCols = ['staff_no', 'first_name', 'last_name', 'nrc_number', 'tpin', 'job_title', 'basic_salary', 'payment_method'];
    $previewCols = collect($preferredCols)->filter(fn ($c) => isset($fields[$c]))->values()->all();
    foreach (array_keys($fields) as $k) {
        if (count($previewCols) >= 8) {
            break;
        }
        if (! in_array($k, $previewCols, true)) {
            $previewCols[] = $k;
        }
    }
@endphp

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <a href="{{ route('employees.import.create') }}" class="text-xs font-semibold text-slate-500 hover:text-navy">← Upload a different file</a>
        <h1 class="text-2xl font-bold text-slate-900">Check your import</h1>
        <p class="text-sm text-slate-500">{{ $draft['filename'] }} • {{ $total }} {{ Str::plural('row', $total) }}</p>
    </div>
    <form method="POST" action="{{ route('employees.import.destroy', $token) }}" class="self-center sm:self-auto">
        @csrf @method('DELETE')
        <button class="px-3 py-2 rounded-lg text-sm font-semibold text-slate-500 hover:text-red-600">Cancel import</button>
    </form>
</div>

{{-- Summary --}}
<div class="grid gap-3 sm:grid-cols-3 mb-6">
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ready to import</div>
        <div class="text-3xl font-bold text-emerald-600">{{ $report['valid'] }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Need fixing</div>
        <div class="text-3xl font-bold {{ $report['invalid'] ? 'text-red-600' : 'text-slate-300' }}">{{ $report['invalid'] }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">With notes</div>
        <div class="text-3xl font-bold text-amber-500">{{ $rows->filter(fn ($r) => $r['warnings'] !== [] && $r['errors'] === [])->count() }}</div>
    </div>
</div>

{{-- Column matching --}}
<details @if($report['missing_required']) open @endif class="mb-6 bg-white rounded-xl border border-slate-200 group">
    <summary class="px-5 py-4 cursor-pointer flex items-center justify-between gap-3">
        <span>
            <span class="font-bold text-slate-900">Column matching</span>
            <span class="block text-xs text-slate-500">{{ count(array_filter($draft['mapping'])) }} of {{ count($draft['headers']) }} columns matched automatically. Open to change.</span>
        </span>
        <span class="text-slate-400 group-open:rotate-180 transition">▾</span>
    </summary>
    @if($report['missing_required'])
        <div class="mx-5 mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Match these required columns before importing: <strong>{{ implode(', ', $report['missing_required']) }}</strong>.
        </div>
    @endif
    <form method="POST" action="{{ route('employees.import.mapping', $token) }}" class="px-5 pb-5">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($draft['headers'] as $index => $header)
                <label class="block rounded-lg border border-slate-200 p-3">
                    <span class="block text-xs text-slate-500 truncate">Your column: <strong class="text-slate-800">{{ $header ?: '(no header)' }}</strong></span>
                    <select name="mapping[{{ $index }}]" class="mt-1.5 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm {{ $draft['mapping'][$index] ? 'bg-emerald-50 border-emerald-200' : '' }}">
                        <option value="">— Don't import —</option>
                        <option value="full_name" @selected($draft['mapping'][$index] === 'full_name')>Full name (first + last)</option>
                        @foreach($fields as $key => $field)
                            <option value="{{ $key }}" @selected($draft['mapping'][$index] === $key)>{{ $field['label'] }}{{ ! empty($field['required']) ? ' *' : '' }}</option>
                        @endforeach
                    </select>
                    <span class="block mt-1 text-[11px] text-slate-400 truncate">e.g. {{ $draft['rows'][0][$index] ?? '' }}</span>
                </label>
            @endforeach
        </div>
        <div class="mt-4 flex justify-center sm:justify-end">
            <button class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700">Save matching &amp; re-check</button>
        </div>
    </form>
</details>

{{-- Rows --}}
<div x-data="{ onlyProblems: {{ $withProblems->isNotEmpty() ? 'true' : 'false' }} }" class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6">
    <div class="px-5 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-bold text-slate-900">Rows</h2>
        @if($withProblems->isNotEmpty())
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                <input type="checkbox" x-model="onlyProblems"> Show only rows that need fixing
            </label>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2">Line</th>
                    @foreach($previewCols as $col)<th class="px-4 py-2 whitespace-nowrap">{{ $fields[$col]['label'] ?? ucfirst(str_replace('_', ' ', $col)) }}</th>@endforeach
                    <th class="px-4 py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rows as $row)
                    @php($bad = $row['errors'] !== [])
                    <tr x-show="!onlyProblems || {{ $bad ? 'true' : 'false' }}" class="{{ $bad ? 'bg-red-50/50' : '' }} align-top">
                        <td class="px-4 py-2 text-slate-400">{{ $row['line'] }}</td>
                        @foreach($previewCols as $col)
                            <td class="px-4 py-2 whitespace-nowrap">
                                @if($col === 'basic_salary')
                                    {{ number_format((float) ($row['data'][$col] ?? 0), 2) }}
                                @elseif($col === 'staff_no' && empty($row['data'][$col]))
                                    <span class="text-slate-400 italic">auto</span>
                                @else
                                    {{ str_replace('_', ' ', (string) ($row['data'][$col] ?? '')) }}
                                @endif
                            </td>
                        @endforeach
                        <td class="px-4 py-2 min-w-64">
                            @if($bad)
                                <ul class="text-xs text-red-700 space-y-0.5">@foreach($row['errors'] as $e)<li>• {{ $e }}</li>@endforeach</ul>
                            @else
                                <span class="text-xs font-semibold text-emerald-700">✓ Ready</span>
                            @endif
                            @if($row['warnings'])
                                <ul class="mt-1 text-xs text-amber-700 space-y-0.5">@foreach($row['warnings'] as $w)<li>• {{ $w }}</li>@endforeach</ul>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Commit --}}
<form method="POST" action="{{ route('employees.import.commit', $token) }}" class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    @csrf
    <div class="text-sm text-slate-600 text-center md:text-left">
        @if($report['valid'] === 0)
            <strong class="text-slate-900">Nothing to import yet.</strong> Fix the file and upload it again, or adjust the column matching.
        @elseif($report['invalid'])
            <strong class="text-slate-900">{{ $report['valid'] }} rows are ready.</strong> {{ $report['invalid'] }} {{ Str::plural('row', $report['invalid']) }} with problems will be skipped — you can import them later.
        @else
            <strong class="text-slate-900">All {{ $report['valid'] }} rows are ready.</strong> Each employee gets an active contract and your required-document checklist.
        @endif
        <label class="mt-2 flex items-center justify-center md:justify-start gap-2 text-xs font-semibold text-slate-700">
            <input type="checkbox" name="create_portal_logins" value="1">
            Create self-service portal logins for employees with an email (sign-in details are emailed)
        </label>
    </div>
    <button @disabled($report['valid'] === 0) class="shrink-0 px-5 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold disabled:opacity-40 disabled:cursor-not-allowed">
        Import {{ $report['valid'] }} {{ Str::plural('employee', $report['valid']) }}
    </button>
</form>
@error('import')<p class="mt-3 text-sm text-red-600 text-center">{{ $message }}</p>@enderror
@endsection
