@extends('layouts.app')
@section('title', 'Employee Documents — ZamSmart Payroll')

@section('content')
@php
    $reqCatalogJs = $requirements->map(fn ($r) => [
        'id' => $r->id,
        'name' => $r->name,
        'description' => $r->description ?? '',
    ])->values()->all();
@endphp

<div x-data="{
        showBulkModal: false,
        selectedReqId: '',
        title: '',
        instructions: '',
        target: 'all_active',
        catalog: @js($reqCatalogJs),
        onSelectReq() {
            const found = this.catalog.find(r => String(r.id) === String(this.selectedReqId));
            if (found) {
                this.title = found.name;
                this.instructions = found.description;
            }
        }
    }"
    @keydown.escape.window="showBulkModal = false"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Employee Documents & Compliance</h1>
            <p class="text-sm text-slate-500">Prompt staff to upload required HR/statutory documents, review submissions, and track expiries.</p>
        </div>
        <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
            <a href="{{ route('settings.index') }}#document-requirements" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                Manage Templates
            </a>
            <button type="button" @click="showBulkModal = true" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
                + Bulk Prompt Employees
            </button>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-6 text-center sm:text-left">
        <a href="{{ route('documents.index', ['status' => 'uploaded']) }}" class="bg-white rounded-xl border {{ $filter === 'uploaded' ? 'border-sky-400 ring-2 ring-sky-100' : 'border-slate-200' }} p-4 hover:border-sky-300">
            <div class="text-[11px] uppercase font-semibold text-sky-700">Pending HR Review</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $counts['uploaded'] }}</div>
        </a>
        <a href="{{ route('documents.index', ['status' => 'requested']) }}" class="bg-white rounded-xl border {{ $filter === 'requested' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200' }} p-4 hover:border-amber-300">
            <div class="text-[11px] uppercase font-semibold text-amber-700">Awaiting Employee</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $counts['requested'] }}</div>
        </a>
        <a href="{{ route('documents.index', ['status' => 'rejected']) }}" class="bg-white rounded-xl border {{ $filter === 'rejected' ? 'border-rose-400 ring-2 ring-rose-100' : 'border-slate-200' }} p-4 hover:border-rose-300">
            <div class="text-[11px] uppercase font-semibold text-rose-700">Rejected / Re-upload</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $counts['rejected'] }}</div>
        </a>
        <a href="{{ route('documents.index', ['status' => 'approved']) }}" class="bg-white rounded-xl border {{ $filter === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200' }} p-4 hover:border-emerald-300">
            <div class="text-[11px] uppercase font-semibold text-emerald-700">Verified</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $counts['approved'] }}</div>
        </a>
        <a href="{{ route('documents.index', ['status' => 'expiring']) }}" class="bg-white rounded-xl border {{ $filter === 'expiring' ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200' }} p-4 hover:border-indigo-300">
            <div class="text-[11px] uppercase font-semibold text-indigo-700">Expiring (30d)</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $counts['expiring'] }}</div>
        </a>
    </div>

    {{-- Filter Pills --}}
    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-4 text-xs font-semibold">
        @foreach(['all' => "All ({$counts['all']})", 'uploaded' => "Pending Review ({$counts['uploaded']})", 'requested' => "Requested ({$counts['requested']})", 'rejected' => "Rejected ({$counts['rejected']})", 'approved' => "Approved ({$counts['approved']})", 'expiring' => "Expiring Soon ({$counts['expiring']})"] as $key => $label)
            <a href="{{ route('documents.index', $key === 'all' ? [] : ['status' => $key]) }}"
               class="px-3 py-1.5 rounded-full {{ $filter === $key ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Documents Table --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Document & Prompt</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Due / Expiry</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($documents as $doc)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('employees.documents.index', $doc->employee) }}" class="font-semibold text-slate-900 hover:text-teal-700 text-sm">
                                {{ $doc->employee->full_name }}
                            </a>
                            <div class="text-[11px] text-slate-500">{{ $doc->employee->staff_no }} • {{ $doc->employee->job_title }}</div>
                        </td>
                        <td class="px-4 py-3 max-w-md">
                            <div class="font-semibold text-slate-900 text-sm">{{ $doc->title }}</div>
                            @if($doc->instructions)
                                <div class="text-[11px] text-slate-500 line-clamp-2 mt-0.5">{{ $doc->instructions }}</div>
                            @endif
                            @if($doc->original_filename)
                                <div class="text-[11px] text-teal-700 mt-1">
                                    📎 {{ $doc->original_filename }} ({{ $doc->formattedFileSize() }})
                                </div>
                            @endif
                            @if($doc->review_note)
                                <div class="text-[11px] text-rose-700 mt-1 italic">Review note: "{{ $doc->review_note }}"</div>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @php
                                $badge = match($doc->status) {
                                    'approved' => 'bg-emerald-100 text-emerald-700',
                                    'uploaded' => 'bg-sky-100 text-sky-700',
                                    'rejected' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-amber-100 text-amber-700',
                                };
                                $statusLabel = match($doc->status) {
                                    'uploaded' => 'PENDING REVIEW',
                                    default => strtoupper($doc->status),
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badge }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-[11px] text-slate-600">
                            @if($doc->due_date)
                                <div>Due: <span class="{{ $doc->isPendingAction() && $doc->due_date->isPast() ? 'text-rose-600 font-bold' : '' }}">{{ $doc->due_date->format('d M Y') }}</span></div>
                            @endif
                            @if($doc->expires_at)
                                <div>Exp: <span class="{{ $doc->isExpired() ? 'text-rose-600 font-bold' : ($doc->isExpiringSoon() ? 'text-amber-700 font-semibold' : '') }}">{{ $doc->expires_at->format('d M Y') }}</span></div>
                            @endif
                            @if(!$doc->due_date && !$doc->expires_at)
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                @if($doc->file_path)
                                    <a href="{{ route('documents.download', $doc) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold">Download</a>
                                @endif
                                @if($doc->status === 'uploaded')
                                    <form method="POST" action="{{ route('documents.review', $doc) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('documents.review', $doc) }}" class="inline-flex items-center gap-1" x-data="{ open: false }">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="button" x-show="!open" @click="open = true" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold">Reject</button>
                                        <template x-if="open">
                                            <span class="inline-flex items-center gap-1">
                                                <input name="review_note" required placeholder="Reason..." class="w-36 rounded border border-rose-300 px-2 py-0.5 text-[11px]">
                                                <button type="submit" class="px-2 py-1 rounded bg-rose-600 text-white font-semibold">Send</button>
                                            </span>
                                        </template>
                                    </form>
                                @endif
                                <a href="{{ route('employees.documents.index', $doc->employee) }}" class="px-2 py-1 rounded text-teal-700 hover:bg-teal-50 font-semibold">Manage</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            No documents match this filter yet. Click <strong>+ Bulk Prompt Employees</strong> above to request documents from your team.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Centered Bulk Prompt Modal --}}
    <div x-show="showBulkModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" aria-modal="true" role="dialog">
        <div @click="showBulkModal = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>
        <div class="relative z-10 w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Bulk Prompt Employees for Document</h2>
                    <p class="text-xs text-slate-500">Creates portal prompts and sends email notifications to selected staff.</p>
                </div>
                <button type="button" @click="showBulkModal = false" class="text-slate-400 hover:text-slate-700 text-lg">✕</button>
            </div>

            <form method="POST" action="{{ route('documents.bulk-prompt') }}" class="p-6 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Choose Document Template (optional)</label>
                    <select name="document_requirement_id" x-model="selectedReqId" @change="onSelectReq()" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Custom One-Off Request --</option>
                        @foreach($requirements as $req)
                            <option value="{{ $req->id }}">{{ $req->name }} {{ $req->is_required ? '(Required)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Document Title *</label>
                    <input name="title" x-model="title" required placeholder="e.g. Updated 2026 NRC / Tax Clearance" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Instructions for Employee</label>
                    <textarea name="instructions" x-model="instructions" rows="2" placeholder="What should the employee upload?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Due Date (optional)</label>
                        <input type="date" name="due_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Employees *</label>
                        <select name="target" x-model="target" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="all_active">All Active Employees ({{ $employees->count() }})</option>
                            <option value="selected">Select Specific Employees</option>
                        </select>
                    </div>
                </div>

                <div x-show="target === 'selected'" class="rounded-lg border border-slate-200 p-3 max-h-40 overflow-y-auto space-y-1.5 bg-slate-50">
                    @foreach($employees as $emp)
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" class="rounded border-slate-300 text-teal-600">
                            <span class="font-semibold">{{ $emp->full_name }}</span>
                            <span class="text-slate-500">({{ $emp->staff_no }})</span>
                        </label>
                    @endforeach
                </div>

                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="skip_existing" value="1" checked class="rounded border-slate-300 text-teal-600">
                    <span>Skip employees who already have this document requested or approved</span>
                </label>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showBulkModal = false" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">Send Document Prompts</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
