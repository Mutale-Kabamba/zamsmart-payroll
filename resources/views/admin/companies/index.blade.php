@extends('layouts.app')
@section('title', 'My companies — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <h1 class="text-2xl font-bold text-slate-900">My companies</h1>
    <p class="text-sm text-slate-500">Every employer you work for on ZamSmart. Each one's data stays separate; switch to work in it.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($companies as $c)
        <div class="bg-white rounded-xl border {{ $c['active'] ? 'border-accent ring-1 ring-accent/30' : 'border-slate-200' }} p-5 flex flex-col">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">{{ $c['company']->name }}</div>
                    <div class="text-xs text-slate-500">{{ $c['membership']->role === 'admin' ? 'Admin' : 'HR / Accountant' }}</div>
                </div>
                @if($c['active'])
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-accent/15 text-navy">Open now</span>
                @elseif(! $c['approved'])
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500">Awaiting approval</span>
                @endif
            </div>

            @if($c['approved'])
                <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Staff</dt><dd class="text-lg font-bold text-slate-900">{{ $c['employees'] }}</dd></div>
                    <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Drafts</dt><dd class="text-lg font-bold {{ $c['drafts'] ? 'text-amber-600' : 'text-slate-900' }}">{{ $c['drafts'] }}</dd></div>
                    <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Overdue</dt><dd class="text-lg font-bold {{ $c['overdue'] ? 'text-rose-600' : 'text-slate-900' }}">{{ $c['overdue'] }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">
                    @if($c['latest_run']) Latest payroll: {{ $c['latest_run']->displayName() }} ({{ $c['latest_run']->status }}) @else No payroll yet @endif
                    @if($c['due_soon']) · {{ $c['due_soon'] }} {{ Str::plural('return', $c['due_soon']) }} due this week @endif
                </p>
                <div class="mt-4 pt-4 border-t border-slate-100 mt-auto">
                    @if($c['active'])
                        <a href="{{ route('dashboard') }}" class="block text-center px-3 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Go to dashboard</a>
                    @else
                        <form method="POST" action="{{ route('companies.switch', $c['company']) }}">
                            @csrf
                            <button class="w-full px-3 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Switch to {{ $c['company']->name }}</button>
                        </form>
                    @endif
                </div>
            @else
                <p class="mt-4 text-xs text-slate-500">ZamSmart is still verifying this employer. You can switch to it once it is approved.</p>
            @endif
        </div>
    @endforeach
</div>
@endsection
