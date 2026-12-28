@extends('layouts.app')
@section('title', 'Review Uploaded Template — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <a href="{{ route('settings.onboarding.index', ['tab' => 'template']) }}" class="text-xs font-semibold text-slate-500 hover:text-navy-900">← Back to Data &amp; Templates</a>
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Review Your Spreadsheet Template</h1>
    <p class="text-sm text-slate-500">Scanned <strong>{{ $analysis['filename'] }}</strong> ({{ count($analysis['headers']) }} columns). Confirm the fields below to build and lock your custom Excel template.</p>
</div>

<form method="POST" action="{{ route('settings.onboarding.build-template') }}" class="space-y-6">
    @csrf

    {{-- Missing Mandatory Payroll Fields --}}
    @if(! empty($analysis['missing_mandatory']))
        <div class="rounded-xl border-2 border-rose-300 bg-rose-50 p-5">
            <h2 class="text-sm font-bold text-rose-900">Missing Mandatory Payroll Fields (Required to Run Payroll)</h2>
            <p class="text-xs text-rose-700 mt-0.5 mb-3">Your spreadsheet didn't include these core fields. They will be added automatically and locked into your template:</p>
            <div class="flex flex-wrap gap-3">
                @foreach($analysis['missing_mandatory'] as $mf)
                    <label class="inline-flex items-center gap-2 rounded-lg bg-white border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-900">
                        <input type="checkbox" checked disabled class="rounded border-rose-300 text-rose-600">
                        <span>{{ $mf['label'] }} *</span>
                        <input type="hidden" name="matched[{{ $mf['key'] }}][enabled]" value="1">
                        <input type="hidden" name="matched[{{ $mf['key'] }}][required]" value="1">
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Missing Recommended Statutory Fields (NRC, TPIN, NAPSA, NHIMA) --}}
    @if(! empty($analysis['missing_statutory']))
        <div class="rounded-xl border-2 border-amber-300 bg-amber-50 p-5">
            <h2 class="text-sm font-bold text-amber-950">Recommended Zambian Statutory Fields Missing</h2>
            <p class="text-xs text-amber-800 mt-0.5 mb-3">These are pre-ticked because Zambian statutory returns (ZRA, NAPSA, NHIMA) normally require them. Untick any field you don't want to collect right now:</p>
            <div class="flex flex-wrap gap-3">
                @foreach($analysis['missing_statutory'] as $sf)
                    <label class="inline-flex items-center gap-2 rounded-lg bg-white border border-amber-200 px-3 py-2 text-xs font-semibold text-amber-950 cursor-pointer hover:border-amber-400">
                        <input type="checkbox" name="add_statutory[]" value="{{ $sf['key'] }}" checked class="rounded border-amber-400 text-teal-600">
                        <span>Add {{ $sf['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Matched Standard Fields --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-1">Matched Standard Fields ({{ count($analysis['matched']) }})</h2>
        <p class="text-xs text-slate-500 mb-4">We matched these columns from your file to ZamSmart's built-in payroll fields. You can adjust the label or Required setting.</p>
        <div class="grid md:grid-cols-2 gap-3">
            @foreach($analysis['matched'] as $m)
                <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50/40 p-3 text-xs">
                    <input type="checkbox" name="matched[{{ $m['field_key'] }}][enabled]" value="1" checked @disabled($m['locked']) class="rounded border-slate-300 text-emerald-600">
                    @if($m['locked'])
                        <input type="hidden" name="matched[{{ $m['field_key'] }}][enabled]" value="1">
                        <input type="hidden" name="matched[{{ $m['field_key'] }}][required]" value="1">
                    @endif
                    <div class="flex-1 min-w-0">
                        <input type="text" name="matched[{{ $m['field_key'] }}][label]" value="{{ $m['label'] }}" class="w-full rounded border border-emerald-200 bg-white px-2 py-1 text-xs font-semibold text-slate-900">
                        <span class="text-[10px] text-emerald-700">Maps to: {{ $m['field_key'] }}@if($m['example']) · Sample: "{{ $m['example'] }}"@endif</span>
                    </div>
                    <label class="inline-flex items-center gap-1 shrink-0 font-semibold text-slate-700">
                        <input type="checkbox" name="matched[{{ $m['field_key'] }}][required]" value="1" @checked($m['required']) @disabled($m['locked']) class="rounded border-slate-300 text-teal-600">
                        <span>{{ $m['locked'] ? 'Req.' : 'Req.' }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </div>

    {{-- New Custom Fields Detected --}}
    @if(! empty($analysis['custom']))
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <h2 class="text-base font-bold text-slate-900 mb-1">New Custom Fields Detected ({{ count($analysis['custom']) }})</h2>
            <p class="text-xs text-slate-500 mb-4">These columns from your spreadsheet aren't standard fields, so they will be built as custom organization fields (included in your Excel template and Employee form).</p>
            <div class="space-y-2">
                @foreach($analysis['custom'] as $idx => $cf)
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-lg border border-sky-200 bg-sky-50/40 p-3 text-xs">
                        <input type="hidden" name="custom[{{ $idx }}][key]" value="{{ $cf['key'] }}">
                        <label class="sm:col-span-1 inline-flex items-center gap-1">
                            <input type="checkbox" name="custom[{{ $idx }}][include]" value="1" checked class="rounded border-slate-300 text-sky-600">
                            <span class="sm:hidden font-semibold">Keep</span>
                        </label>
                        <input type="text" name="custom[{{ $idx }}][label]" value="{{ $cf['label'] }}" class="sm:col-span-5 rounded border border-sky-200 bg-white px-2.5 py-1.5 text-xs font-semibold">
                        <input type="text" name="custom[{{ $idx }}][example]" value="{{ $cf['example'] }}" placeholder="Sample value" class="sm:col-span-4 rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                        <label class="sm:col-span-2 inline-flex items-center gap-1.5 font-semibold text-slate-700">
                            <input type="checkbox" name="custom[{{ $idx }}][required]" value="1" class="rounded border-slate-300 text-teal-600">
                            <span>Required</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
        <p class="text-xs text-slate-500">Building locks this template so it stays consistent. Only an <strong>Employer Admin</strong> can unlock it later.</p>
        <div class="flex gap-2 justify-end">
            <a href="{{ route('settings.onboarding.index', ['tab' => 'template']) }}" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700">Cancel</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">Build &amp; Lock Template</button>
        </div>
    </div>
</form>
@endsection
