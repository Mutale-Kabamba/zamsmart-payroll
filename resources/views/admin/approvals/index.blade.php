@extends('layouts.app')
@section('title', 'Approvals — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-0">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Approvals</h1>
        <p class="text-sm text-slate-500">Everything waiting for a decision. You can act on the items under <strong>Waiting for me</strong>.</p>
    </div>
    @can('manage-people')
        <a href="{{ route('settings.approvals.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Who approves what →</a>
    @endcan
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

<div class="mb-4 flex gap-1 border-b border-slate-200 text-sm">
    <a href="{{ route('approvals.index') }}" class="px-3 py-2 -mb-px border-b-2 {{ $tab === 'mine' ? 'border-teal-600 font-semibold text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
        Waiting for me <span class="ml-1 rounded-full bg-amber-100 text-amber-800 px-1.5 text-[11px] font-semibold">{{ $waiting->count() }}</span>
    </a>
    <a href="{{ route('approvals.index', ['tab' => 'progress']) }}" class="px-3 py-2 -mb-px border-b-2 {{ $tab === 'progress' ? 'border-teal-600 font-semibold text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
        Waiting for others <span class="ml-1 rounded-full bg-slate-100 text-slate-600 px-1.5 text-[11px] font-semibold">{{ $inProgress->count() }}</span>
    </a>
</div>

@php $list = $tab === 'mine' ? $waiting : $inProgress; @endphp
@forelse($list as $r)
    <div class="mb-3">@include('admin.approvals._row', ['r' => $r, 'canAct' => $tab === 'mine'])</div>
@empty
    <x-ui.card>
        <x-ui.empty-state icon="check" :title="$tab === 'mine' ? 'Nothing is waiting for you.' : 'Nothing is waiting for anyone else.'" compact>
            {{ $tab === 'mine' ? 'Anything that needs your decision (payroll, leave, loans, payment details or contractor payments) will appear here.' : 'Requests waiting on someone else\'s decision show here.' }}
        </x-ui.empty-state>
    </x-ui.card>
@endforelse
@endsection
