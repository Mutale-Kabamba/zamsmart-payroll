@extends('layouts.app')
@section('title', 'Team approvals — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <h1 class="text-2xl font-bold text-slate-900">Team approvals</h1>
    <p class="text-sm text-slate-500">Requests from the people who report to you. Once you approve, they go on to the next approver (if any).</p>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

@forelse($waiting as $r)
    <div class="mb-3">@include('admin.approvals._row', ['r' => $r, 'canAct' => true])</div>
@empty
    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-8 text-sm text-slate-500 text-center">
        Nothing is waiting for you right now.
        @if($employee->directReports()->exists())
            <div class="mt-1 text-xs text-slate-400">@php $reports = $employee->directReports()->count(); @endphp {{ $reports }} {{ $reports === 1 ? 'person reports' : 'people report' }} to you.</div>
        @endif
    </div>
@endforelse
@endsection
