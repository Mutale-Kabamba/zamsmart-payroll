@extends('layouts.app')
@section('title', 'Compliance — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Compliance centre</h1>
        <p class="text-sm text-slate-500">What you owe ZRA, NAPSA, NHIMA and WCFCB, worked out from approved payroll and contractor payments. Record each return once filed and paid; reminders stop.</p>
    </div>
    <div class="flex gap-1 text-xs font-semibold justify-center">
        @foreach([3, 6, 12] as $m)
            <a href="{{ route('compliance.index', ['months' => $m]) }}" class="px-3 py-1.5 rounded-full {{ $months === $m ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $m }} months</a>
        @endforeach
    </div>
</div>

@error('filing')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<div class="grid gap-3 grid-cols-2 sm:grid-cols-4 mb-6">
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Overdue</div>
        <div class="text-3xl font-bold {{ ($counts['overdue'] ?? 0) ? 'text-rose-600' : 'text-slate-300' }}">{{ $counts['overdue'] ?? 0 }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Due this week</div>
        <div class="text-3xl font-bold {{ ($counts['due_soon'] ?? 0) ? 'text-amber-600' : 'text-slate-300' }}">{{ $counts['due_soon'] ?? 0 }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Filed &amp; paid</div>
        <div class="text-3xl font-bold text-emerald-600">{{ $counts['done'] ?? 0 }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Still to pay</div>
        <div class="text-2xl font-bold text-navy">K {{ number_format($outstanding, 2) }}</div>
    </div>
</div>

<div class="space-y-2">
    @forelse($rows as $row)
        @php
            $f = $row['filing'];
            $tone = ['overdue' => 'border-rose-200', 'due_soon' => 'border-amber-200', 'done' => 'border-slate-200 opacity-80', 'upcoming' => 'border-slate-200'][$row['status']];
            $badge = ['overdue' => ['bg-rose-100 text-rose-700', 'Overdue'], 'due_soon' => ['bg-amber-100 text-amber-800', 'Due soon'], 'done' => ['bg-emerald-100 text-emerald-700', 'Filed & paid'], 'upcoming' => ['bg-slate-100 text-slate-600', 'Upcoming']][$row['status']];
        @endphp
        <div x-data="{ open: false }" class="bg-white rounded-xl border {{ $tone }}">
            <div class="p-4 flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $row['label'] }}</span>
                        <span class="text-sm text-slate-500">{{ $row['period_label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badge[0] }}">{{ $badge[1] }}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ $row['body'] }} • due {{ $row['due']->format('D d M Y') }}
                        @if($f?->filed_at) • filed {{ $f->filed_at->format('d M') }} @endif
                        @if($f?->paid_at) • paid {{ $f->paid_at->format('d M') }}{{ $f->amount_paid !== null ? ' (K '.number_format($f->amount_paid, 2).')' : '' }} @endif
                        @if($f?->receipt_no) • receipt {{ $f->receipt_no }} @endif
                    </div>
                    @if($f && $f->amount_paid !== null && abs($f->amount_paid - $row['amount']) > 0.01)
                        <div class="text-xs text-amber-700 mt-0.5">Amount paid differs from the K {{ number_format($row['amount'], 2) }} in approved payroll.</div>
                    @endif
                </div>
                <div class="text-right">
                    <div class="text-lg font-bold text-navy tabular-nums">K {{ number_format($row['amount'], 2) }}</div>
                </div>
                <div class="flex gap-2 justify-center text-xs font-semibold">
                    @if($f?->proof_path)<a href="{{ route('compliance.proof', $f) }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-50">Proof</a>@endif
                    <button type="button" @click="open = ! open" class="px-3 py-1.5 rounded-lg {{ $row['status'] === 'done' ? 'border border-slate-300 text-slate-700' : 'bg-teal-600 hover:bg-teal-700 text-white' }}">{{ $f ? 'Update' : 'Record filing' }}</button>
                </div>
            </div>
            <form x-show="open" x-cloak method="POST" action="{{ route('compliance.record') }}" enctype="multipart/form-data" class="border-t border-slate-100 p-4 grid gap-3 sm:grid-cols-6 items-end">
                @csrf
                <input type="hidden" name="period" value="{{ $row['period'] }}">
                <input type="hidden" name="agency" value="{{ $row['agency'] }}">
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Filed on</label><input type="date" name="filed_at" value="{{ $f?->filed_at?->toDateString() ?? now()->toDateString() }}" max="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Paid on</label><input type="date" name="paid_at" value="{{ $f?->paid_at?->toDateString() }}" max="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Amount paid (K)</label><input type="number" step="0.01" min="0" name="amount_paid" value="{{ $f?->amount_paid ?? $row['amount'] }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Receipt / PRN</label><input name="receipt_no" value="{{ $f?->receipt_no }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Proof (PDF / photo)</label><input type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs"></div>
                <button class="px-3 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-xs font-semibold">Save</button>
            </form>
        </div>
    @empty
        <x-ui.card>
            <x-ui.empty-state icon="document" title="Nothing to file yet">
                Returns appear here once a payroll run is approved.
                <x-slot:actions><x-ui.button variant="secondary" size="sm" :href="route('payroll.index')">Go to payroll runs</x-ui.button></x-slot:actions>
            </x-ui.empty-state>
        </x-ui.card>
    @endforelse
</div>

<p class="mt-6 text-xs text-slate-400">Due dates: PAYE, NAPSA, NHIMA and SDL by the 10th of the following month; WHT by the 14th; WCFCB return of earnings by 31 March. Check the authority's notices for changes and holidays.</p>
@endsection
