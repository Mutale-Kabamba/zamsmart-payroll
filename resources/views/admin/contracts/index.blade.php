@extends('layouts.app')
@section('title', 'Contracts — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <a href="{{ route('employees.edit', $employee) }}" class="text-xs font-semibold text-teal-700 hover:underline">← {{ $employee->full_name }}</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Written contracts</h1>
        <p class="text-sm text-slate-500">Build the contract from the employee's record, send it to their portal and they sign it online.</p>
    </div>
    <form method="POST" action="{{ route('employees.contracts.store', $employee) }}">@csrf
        <button class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">+ New contract</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
    @forelse($documents as $doc)
        <a href="{{ route('contracts.edit', $doc) }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-3 hover:bg-slate-50">
            <div>
                <div class="font-semibold text-slate-900">C-{{ str_pad($doc->id, 5, '0', STR_PAD_LEFT) }} • {{ \App\Models\ContractDocument::CONTRACT_TYPES[$doc->get('term.contract_type')] ?? '—' }}</div>
                <div class="text-xs text-slate-500">
                    From {{ $doc->get('term.start_date') ? \Carbon\Carbon::parse($doc->get('term.start_date'))->format('d M Y') : '—' }}
                    • K {{ number_format((float) $doc->get('pay.basic_salary'), 2) }} basic
                    @if($doc->accepted_at) • signed {{ $doc->accepted_at->format('d M Y') }} @elseif($doc->sent_at) • sent {{ $doc->sent_at->format('d M Y') }} @endif
                </div>
                @if($doc->needsCommissionerNotice())<div class="text-xs text-amber-700 mt-0.5">Tell the Labour Commissioner by {{ $doc->commissioner_notice_due->format('d M Y') }}</div>@endif
            </div>
            <span class="self-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $doc->statusClasses() }}">{{ $doc->statusLabel() }}</span>
        </a>
    @empty
        <div class="p-10 text-center text-sm text-slate-500">No written contracts yet.</div>
    @endforelse
</div>
@endsection
