@extends('layouts.app')
@section('title', 'Contract — ZamSmart Payroll')

@section('content')
@php $editable = $doc->isEditable(); @endphp
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <a href="{{ route('employees.contracts.index', $doc->employee) }}" class="text-xs font-semibold text-teal-700 hover:underline">← Contracts for {{ $doc->employee->full_name }}</a>
        <div class="flex flex-wrap items-center gap-2 justify-center sm:justify-start mt-1">
            <h1 class="text-2xl font-bold text-slate-900">Contract C-{{ str_pad($doc->id, 5, '0', STR_PAD_LEFT) }}</h1>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $doc->statusClasses() }}">{{ $doc->statusLabel() }}</span>
        </div>
    </div>
    <div class="flex flex-wrap gap-2 justify-center">
        <a href="{{ route('contracts.pdf', $doc) }}" target="_blank" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">{{ $editable ? 'Preview PDF' : 'Download PDF' }}</a>
        @if(in_array($doc->status, ['draft', 'sent']))
            <form method="POST" action="{{ route('contracts.void', $doc) }}" onsubmit="return confirm('Withdraw this contract?')">@csrf
                <button class="px-4 py-2 rounded-lg text-red-600 hover:bg-red-50 text-sm font-semibold">Withdraw</button>
            </form>
        @endif
    </div>
</div>

@error('contract')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

@if($doc->status === 'sent')
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Sent {{ $doc->sent_at?->format('d M Y H:i') }}. Waiting for {{ $doc->employee->first_name }} to sign in the portal.</div>
@elseif($doc->status === 'declined')
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><strong>{{ $doc->employee->first_name }} asked for changes:</strong> {{ $doc->declined_reason }}<br><span class="text-xs">Start a new contract with the changes.</span></div>
@elseif($doc->status === 'accepted')
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        Signed electronically by <strong>{{ $doc->accepted_name }}</strong> on {{ $doc->accepted_at->format('d M Y H:i') }} (IP {{ $doc->accepted_ip ?? 'unknown' }}).
    </div>
    @if($doc->commissioner_notice_due)
        <div class="mb-6 rounded-xl border {{ $doc->commissioner_notified_at ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50' }} p-4 text-sm">
            @if($doc->commissioner_notified_at)
                Labour Commissioner told on {{ $doc->commissioner_notified_at->format('d M Y') }}{{ $doc->commissioner_reference ? ' (ref. '.$doc->commissioner_reference.')' : '' }}.
            @else
                <div class="text-amber-900 mb-2"><strong>Labour Commissioner notice due {{ $doc->commissioner_notice_due->format('d M Y') }}.</strong> Contracts of six months or more are reported to the Labour Office. Record it here once done.</div>
                <form method="POST" action="{{ route('contracts.notified', $doc) }}" class="flex flex-col sm:flex-row gap-2">@csrf
                    <input type="date" name="notified_on" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="rounded-lg border border-amber-300 px-3 py-2 text-sm" aria-label="Date notified">
                    <input name="reference" placeholder="Reference (optional)" class="flex-1 rounded-lg border border-amber-300 px-3 py-2 text-sm">
                    <button class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold">Mark as told</button>
                </form>
            @endif
        </div>
    @endif
@endif

<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('contracts.update', $doc) }}" class="lg:col-span-2 space-y-4" x-data="{ type: '{{ old('p.term.contract_type', $doc->get('term.contract_type')) }}' }">
        @csrf @method('PUT')
        <fieldset @disabled(! $editable) class="space-y-4">
            @foreach($form as $section => $fields)
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">{{ $loop->iteration }}. {{ $section }}</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach($fields as $path => $field)
                            @php [$label, $type] = $field; $hint = $field[2] ?? null; $name = 'p['.str_replace('.', '][', $path).']'; $value = old('p.'.$path, $doc->get($path)); @endphp
                            <div class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}" @if($path === 'term.end_date' || $path === 'pay.gratuity_percent') x-show="type === 'fixed_term'" @endif>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                                @if($type === 'textarea')
                                    <textarea name="{{ $name }}" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $value }}</textarea>
                                @elseif($type === 'contract_type')
                                    <select name="{{ $name }}" x-model="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach(\App\Models\ContractDocument::CONTRACT_TYPES as $key => $text)<option value="{{ $key }}">{{ $text }}</option>@endforeach
                                    </select>
                                @else
                                    <input name="{{ $name }}" value="{{ $value }}" type="{{ $type === 'money' || $type === 'number' ? 'number' : ($type === 'date' ? 'date' : 'text') }}" @if($type === 'money') step="0.01" min="0" @elseif($type === 'number') step="0.5" min="0" @endif class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @endif
                                @if($hint)<p class="text-[11px] text-slate-400 mt-0.5">{{ $hint }}</p>@endif
                                @error('p.'.$path)<p class="text-xs text-red-600 mt-0.5">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </fieldset>

        @if($editable)
            <div class="flex flex-wrap gap-2 justify-center sm:justify-end sticky bottom-4">
                <button name="action" value="save" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 shadow-sm">Save draft</button>
                <button name="action" value="send" class="px-4 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold shadow-sm" onclick="return confirm('Send this contract to {{ $doc->employee->first_name }} to sign? You cannot edit it afterwards.')">Save &amp; send for signature</button>
            </div>
        @endif
    </form>

    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 lg:sticky lg:top-6">
            <h2 class="text-base font-bold text-slate-900 mb-1">Checklist</h2>
            <p class="text-xs text-slate-500 mb-3">Written particulars from the Employment Code Act No. 3 of 2019. Updates when you save.</p>
            @if(empty($checklist['missing']))
                <p class="text-sm text-emerald-700 font-semibold">✓ All required particulars are filled in.</p>
            @else
                <p class="text-xs font-semibold text-rose-700 mb-1">Still needed:</p>
                <ul class="text-sm text-rose-700 list-disc pl-5 space-y-0.5">
                    @foreach($checklist['missing'] as $missing)<li>{{ $missing }}</li>@endforeach
                </ul>
            @endif
            @if(! empty($checklist['warnings']))
                <p class="text-xs font-semibold text-amber-700 mt-4 mb-1">Check:</p>
                <ul class="text-sm text-amber-800 list-disc pl-5 space-y-0.5">
                    @foreach($checklist['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach
                </ul>
            @endif
            <p class="text-[11px] text-slate-400 mt-4">This builder is a drafting aid and is not legal advice. Payroll keeps using the salary on the employee's record; update it there if it changes.</p>
        </div>
    </div>
</div>
@endsection
