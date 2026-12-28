@extends('layouts.app')
@section('title', 'My Documents — ZamSmart Payroll')

@section('content')
@php
    $pendingDocsCount = $documents->filter(fn ($d) => $d->isPendingAction())->count();
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Documents</h1>
            @if($pendingDocsCount > 0)
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                    {{ $pendingDocsCount }} Action Required
                </span>
            @endif
        </div>
        <p class="text-sm text-slate-500 mt-0.5">Upload HR-requested documents and review or sign your employment contracts.</p>
    </div>
    <p class="text-xs text-slate-500">Accepted: PDF, JPG, PNG, DOC/DOCX (max 5MB)</p>
</div>

{{-- Instant Official Letters & YTD Summary --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 mb-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Instant Official Letters &amp; {{ $ytd['year'] }} Earnings</h2>
            <p class="text-xs text-slate-500 mt-0.5">Download a branded employment verification letter for banks, landlords, or visas — no waiting on HR.</p>
        </div>
        <a href="{{ route('portal.p9', $ytd['year']) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800 self-start sm:self-auto whitespace-nowrap">
            Download {{ $ytd['year'] }} P9 Tax PDF
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
            <p class="text-xs text-slate-500">YTD Gross Pay</p>
            <p class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">K{{ number_format($ytd['gross_pay'], 2) }}</p>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
            <p class="text-xs text-slate-500">YTD Net Take-Home</p>
            <p class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">K{{ number_format($ytd['net_pay'], 2) }}</p>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
            <p class="text-xs text-slate-500">YTD PAYE Tax</p>
            <p class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">K{{ number_format($ytd['paye'], 2) }}</p>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
            <p class="text-xs text-slate-500">YTD NAPSA (Saved)</p>
            <p class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">K{{ number_format($ytd['napsa_employee'], 2) }}</p>
        </div>
    </div>

    <form action="{{ route('portal.letters.employment') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end pt-1">
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Addressed To <span class="text-slate-400">(optional)</span></label>
            <input type="text" name="addressed_to" placeholder="e.g. Zanaco Loans Dept." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Purpose <span class="text-slate-400">(optional)</span></label>
            <input type="text" name="purpose" placeholder="e.g. Bank loan, Visa, Tenancy" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <button type="submit" class="w-full px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold whitespace-nowrap">
                Download Employment Letter PDF
            </button>
        </div>
    </form>
</div>

{{-- Employment contracts: sign online --}}
@foreach($contracts->where('status', 'sent') as $contract)
    <div id="contracts" class="bg-white rounded-xl border-2 border-accent p-5 sm:p-6 mb-6" x-data="{ mode: null }">
        <h2 class="text-base font-bold text-slate-900">Your employment contract is ready to sign</h2>
        <p class="text-sm text-slate-600 mt-1">Read it carefully. If you agree, type your full name to sign. If something is wrong, tell HR what to change.</p>
        @error('contract')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        <div class="mt-4 flex flex-wrap gap-2 justify-center sm:justify-start">
            <a href="{{ route('portal.contracts.pdf', $contract) }}" target="_blank" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">Read the contract (PDF)</a>
            <button type="button" @click="mode = 'sign'" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Sign</button>
            <button type="button" @click="mode = 'decline'" class="px-4 py-2 rounded-lg text-slate-600 hover:bg-slate-100 text-sm font-semibold">Ask for changes</button>
        </div>
        <form x-show="mode === 'sign'" x-cloak method="POST" action="{{ route('portal.contracts.accept', $contract) }}" class="mt-4 space-y-3 max-w-md">
            @csrf
            <label class="block text-xs font-semibold text-slate-700">Type your full name: <span class="font-normal text-slate-500">{{ $contract->get('employee.full_name') }}</span></label>
            <input name="typed_name" required autocomplete="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <label class="flex items-start gap-2 text-xs text-slate-700"><input type="checkbox" name="agree" value="1" required class="mt-0.5"> I have read this contract and agree to its terms. I understand that typing my name is my electronic signature.</label>
            @error('agree')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <button class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Sign contract</button>
        </form>
        <form x-show="mode === 'decline'" x-cloak method="POST" action="{{ route('portal.contracts.decline', $contract) }}" class="mt-4 space-y-3 max-w-md">
            @csrf
            <textarea name="reason" required rows="3" placeholder="What should be changed?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <button class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Send to HR</button>
        </form>
    </div>
@endforeach

@if($contracts->where('status', 'accepted')->isNotEmpty())
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50/50 px-5 py-3 text-sm text-slate-700 text-center sm:text-left">
        <span class="font-semibold text-emerald-800">Signed contracts:</span>
        @foreach($contracts->where('status', 'accepted') as $contract)
            <a href="{{ route('portal.contracts.pdf', $contract) }}" target="_blank" class="font-semibold text-teal-700 hover:underline">signed {{ $contract->accepted_at->format('d M Y') }}</a>@if(! $loop->last), @endif
        @endforeach
    </div>
@endif

{{-- Document Checklist --}}
<div class="bg-white rounded-xl border {{ $pendingDocsCount > 0 ? 'border-amber-300' : 'border-slate-200' }} p-5 sm:p-6">
    @if($documents->isEmpty())
        <x-ui.empty-state icon="document" title="No document requests">
            When HR asks for a document, such as a copy of your NRC or a certificate, it appears here for you to upload from your phone.
        </x-ui.empty-state>
    @else
        <div class="space-y-3">
            @foreach($documents as $doc)
                <div class="rounded-xl border p-4 {{ $doc->status === 'rejected' ? 'border-rose-200 bg-rose-50/40' : ($doc->status === 'requested' ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200 bg-slate-50/40') }}">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 text-center lg:text-left">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2">
                                <span class="font-semibold text-sm text-slate-900">{{ $doc->title }}</span>
                                @php
                                    $badge = match($doc->status) {
                                        'approved' => 'bg-emerald-100 text-emerald-700',
                                        'uploaded' => 'bg-sky-100 text-sky-700',
                                        'rejected' => 'bg-rose-100 text-rose-700',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                    $label = match($doc->status) {
                                        'uploaded' => 'SUBMITTED • PENDING REVIEW',
                                        'approved' => 'VERIFIED',
                                        'rejected' => 'RE-UPLOAD REQUIRED',
                                        default => 'UPLOAD REQUESTED',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badge }}">{{ $label }}</span>
                                @if($doc->due_date && $doc->isPendingAction())
                                    <span class="text-[11px] {{ $doc->due_date->isPast() ? 'text-rose-600 font-bold' : 'text-amber-700 font-medium' }}">
                                        Due {{ $doc->due_date->format('d M Y') }}
                                    </span>
                                @endif
                            </div>
                            @if($doc->instructions)
                                <p class="text-xs text-slate-600 mt-1">{{ $doc->instructions }}</p>
                            @endif
                            @if($doc->status === 'rejected' && $doc->review_note)
                                <p class="text-xs text-rose-700 font-medium mt-1">HR feedback: "{{ $doc->review_note }}"</p>
                            @endif
                            @if($doc->original_filename)
                                <p class="text-[11px] text-teal-700 mt-1">
                                    📎 {{ $doc->original_filename }} ({{ $doc->formattedFileSize() }})
                                    @if($doc->expires_at) • Expires {{ $doc->expires_at->format('d M Y') }} @endif
                                </p>
                            @endif
                        </div>

                        <div class="shrink-0 flex justify-center lg:justify-end">
                            @if($doc->status === 'approved')
                                @if($doc->file_path)
                                    <a href="{{ route('documents.download', $doc) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-xs font-semibold text-slate-700">Download</a>
                                @endif
                            @else
                                <form method="POST" action="{{ route('portal.documents.upload', $doc) }}" enctype="multipart/form-data" class="flex flex-wrap items-center justify-center lg:justify-end gap-2">
                                    @csrf
                                    <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                                           class="text-xs file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 max-w-[230px]">
                                    @if($doc->requirement?->has_expiry)
                                        <input type="date" name="expires_at" value="{{ $doc->expires_at?->toDateString() }}" title="Document Expiry Date"
                                               class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                                    @endif
                                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                                        {{ $doc->file_path ? 'Replace File' : 'Upload' }}
                                    </button>
                                    @if($doc->file_path)
                                        <a href="{{ route('documents.download', $doc) }}" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700">View</a>
                                    @endif
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
