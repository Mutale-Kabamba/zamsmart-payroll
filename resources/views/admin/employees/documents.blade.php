@extends('layouts.app')
@section('title', "Documents: {$employee->full_name} — ZamSmart Payroll")

@section('content')
@php
    $reqCatalogJs = $requirements->map(fn ($r) => [
        'id' => $r->id,
        'name' => $r->name,
        'description' => $r->description ?? '',
    ])->values()->all();
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
    <div>
        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ $employee->full_name }} — Documents</h1>
            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-xs font-semibold">{{ $employee->staff_no }}</span>
        </div>
        <p class="text-sm text-slate-500 mt-0.5">{{ $employee->job_title }} • {{ $employee->email ?: 'No email configured' }}</p>
    </div>
    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
        <a href="{{ route('employees.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">← Employees</a>
        <a href="{{ route('employees.edit', $employee) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Edit Profile</a>
        <form method="POST" action="{{ route('employees.documents.assign-required', $employee) }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                Assign All Required Onboarding Docs
            </button>
        </form>
    </div>
</div>

{{-- Prompt Employee Form --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6"
    x-data="{
        selectedReqId: '',
        title: '',
        instructions: '',
        catalog: @js($reqCatalogJs),
        onSelectReq() {
            const found = this.catalog.find(r => String(r.id) === String(this.selectedReqId));
            if (found) {
                this.title = found.name;
                this.instructions = found.description;
            }
        }
    }">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Prompt {{ $employee->first_name }} to Upload a Document</h2>
    <form method="POST" action="{{ route('employees.documents.prompt', $employee) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-xs">
        @csrf
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Template (optional)</label>
            <select name="document_requirement_id" x-model="selectedReqId" @change="onSelectReq()" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                <option value="">-- Custom Request --</option>
                @foreach($requirements as $req)
                    <option value="{{ $req->id }}">{{ $req->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Document Title *</label>
            <input name="title" x-model="title" required placeholder="e.g. Signed NRC Copy" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Instructions</label>
            <input name="instructions" x-model="instructions" placeholder="Upload clear PDF or photo..." class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Due Date</label>
            <input type="date" name="due_date" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
        </div>
        <div class="md:col-span-1 flex items-end">
            <button type="submit" class="w-full px-3 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">Prompt</button>
        </div>
    </form>
</div>

{{-- Employee Document Checklist --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Document</th>
                <th class="px-3 py-3">Status</th>
                <th class="px-3 py-3">File & Dates</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($employee->documents as $doc)
                <tr class="hover:bg-slate-50/70" x-data="{ showUpload: false, showReject: false }">
                    <td class="px-4 py-3 max-w-md">
                        <div class="font-semibold text-slate-900 text-sm">{{ $doc->title }}</div>
                        @if($doc->instructions)
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $doc->instructions }}</div>
                        @endif
                        @if($doc->review_note)
                            <div class="text-[11px] text-rose-700 mt-1 italic">Note: "{{ $doc->review_note }}"</div>
                        @endif

                        {{-- Inline HR Upload on Behalf --}}
                        <form x-show="showUpload" x-cloak method="POST" action="{{ route('documents.upload-on-behalf', $doc) }}" enctype="multipart/form-data"
                              class="mt-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="text-[11px]">
                            <input type="date" name="expires_at" title="Expiry date (optional)" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                            <button type="submit" class="px-2.5 py-1 rounded bg-teal-600 text-white font-semibold">Upload & Verify</button>
                        </form>

                        {{-- Inline Reject Form --}}
                        <form x-show="showReject" x-cloak method="POST" action="{{ route('documents.review', $doc) }}"
                              class="mt-2.5 p-2.5 rounded-lg bg-rose-50 border border-rose-200 flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <input name="review_note" required placeholder="Reason for rejection (shown to employee)..." class="flex-1 rounded border border-rose-300 bg-white px-2.5 py-1 text-[11px]">
                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white font-semibold">Reject & Re-prompt</button>
                        </form>
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap">
                        @php
                            $badge = match($doc->status) {
                                'approved' => 'bg-emerald-100 text-emerald-700',
                                'uploaded' => 'bg-sky-100 text-sky-700',
                                'rejected' => 'bg-rose-100 text-rose-700',
                                default => 'bg-amber-100 text-amber-700',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badge }}">
                            {{ $doc->status === 'uploaded' ? 'PENDING REVIEW' : strtoupper($doc->status) }}
                        </span>
                    </td>
                    <td class="px-3 py-3 text-[11px] text-slate-600">
                        @if($doc->original_filename)
                            <div class="font-medium text-teal-700">📎 {{ $doc->original_filename }} ({{ $doc->formattedFileSize() }})</div>
                            <div class="text-slate-400">Uploaded {{ $doc->uploaded_at?->format('d M Y H:i') }}</div>
                        @else
                            <div class="text-slate-400">Not uploaded yet</div>
                        @endif
                        @if($doc->due_date)
                            <div>Due: <span class="{{ $doc->isPendingAction() && $doc->due_date->isPast() ? 'text-rose-600 font-bold' : '' }}">{{ $doc->due_date->format('d M Y') }}</span></div>
                        @endif
                        @if($doc->expires_at)
                            <div>Expires: <span class="{{ $doc->isExpired() ? 'text-rose-600 font-bold' : ($doc->isExpiringSoon() ? 'text-amber-700 font-semibold' : '') }}">{{ $doc->expires_at->format('d M Y') }}</span></div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                        @if($doc->file_path)
                            <a href="{{ route('documents.download', $doc) }}" class="inline-block px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold">Download</a>
                        @endif
                        @if($doc->status === 'uploaded')
                            <form method="POST" action="{{ route('documents.review', $doc) }}" class="inline">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Approve</button>
                            </form>
                            <button type="button" @click="showReject = !showReject" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold">Reject</button>
                        @endif
                        <button type="button" @click="showUpload = !showUpload" class="px-2.5 py-1 rounded bg-teal-50 hover:bg-teal-100 text-teal-700 font-semibold">
                            {{ $doc->file_path ? 'Replace' : 'Upload' }}
                        </button>
                        <form method="POST" action="{{ route('documents.destroy', $doc) }}" class="inline" onsubmit="return confirm('Remove this document request?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-2 py-1 rounded text-slate-400 hover:text-rose-600 font-semibold">✕</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                        No documents requested for {{ $employee->first_name }} yet. Use the form above or click <strong>Assign All Required Onboarding Docs</strong>.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
