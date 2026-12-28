@extends('layouts.app')
@section('title', 'Data & Templates — ZamSmart Payroll')

@section('content')
@php
    $enabledCount = count($templateFields);
    $requiredCount = collect($templateFields)->filter(fn ($f) => ! empty($f['required']))->count();
    $customCount = count($customFields);
    $activeDocsCount = $documentRequirements->where('is_active', true)->count();
    $requiredDocsCount = $documentRequirements->where('is_active', true)->where('is_required', true)->count();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data &amp; Templates</h1>
        <p class="text-sm text-slate-500">Manage the employee information you collect, your custom Excel import template, and required document upload prompts anytime.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('employees.import.template') }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
            ↓ Download Excel Template
        </a>
        <a href="{{ route('employees.import.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">
            Import Employees →
        </a>
    </div>
</div>

{{-- Lock Banner --}}
@if($company->template_locked_at)
    <div class="mb-5 rounded-xl border border-slate-300 bg-slate-100 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="text-xs text-slate-700">
            <strong class="text-slate-900">Template Locked</strong> on {{ $company->template_locked_at->format('d M Y, H:i') }}. HR and Accountants can download and import from it; only an Employer Admin can unlock it to edit columns.
        </div>
        @can('manage-settings')
            <form method="POST" action="{{ route('settings.onboarding.unlock-template') }}">
                @csrf
                <button class="px-3 py-1.5 rounded-lg border border-slate-400 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800">Unlock Template</button>
            </form>
        @endcan
    </div>
@endif

@error('template')<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>@enderror
@error('template_file')<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>@enderror

{{-- 3-Tab Navigation --}}
<div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3" role="tablist" aria-label="Data and template sections">
    @foreach([
        ['key' => 'fields', 'label' => 'Employee Data Fields', 'meta' => $enabledCount.' active'],
        ['key' => 'template', 'label' => 'Excel Import Template', 'meta' => $requiredCount.' required'],
        ['key' => 'documents', 'label' => 'Document Requirements', 'meta' => $requiredDocsCount.' required / '.$activeDocsCount],
    ] as $t)
        <a href="{{ route('settings.onboarding.index', ['tab' => $t['key']]) }}"
           role="tab" aria-selected="{{ $tab === $t['key'] ? 'true' : 'false' }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 {{ $tab === $t['key'] ? 'bg-navy-900 text-white ' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent hover:text-navy-900' }}">
            <span>{{ $t['label'] }}</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $tab === $t['key'] ? 'bg-white/15 text-accent-light' : 'bg-slate-100 text-slate-500' }}">{{ $t['meta'] }}</span>
        </a>
    @endforeach
</div>

{{-- ==================== TAB 1: EMPLOYEE DATA FIELDS ==================== --}}
@if($tab === 'fields')
    <div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
        <h2 class="text-sm font-bold text-slate-900">Industry Starting Presets</h2>
        <p class="text-xs text-slate-500 mb-4">Quickly switch to a tailored setup for your sector, then fine-tune any field below.</p>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($presets as $key => $preset)
                <form method="POST" action="{{ route('settings.onboarding.preset') }}" class="flex">
                    @csrf
                    <input type="hidden" name="preset" value="{{ $key }}">
                    <button type="submit" class="w-full text-left rounded-xl border border-slate-200 hover:border-accent hover:bg-sky-50/50 p-4 transition flex flex-col justify-between">
                        <div>
                            <p class="text-sm font-bold text-navy-900">{{ $preset['label'] }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ $preset['hint'] }}</p>
                        </div>
                        <span class="mt-3 text-xs font-semibold text-accent">Apply preset →</span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('settings.onboarding.fields') }}" class="bg-white rounded-xl border border-slate-200 p-6"
          x-data="{ customFields: @js($customFields) }">
        @csrf @method('PATCH')

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Standard &amp; Custom Fields</h2>
                <p class="text-xs text-slate-500">First name, Last name, and Basic salary are always required. Rename any label to match your institution (e.g. <em>Staff No</em> → <em>TS / Employee Number</em>).</p>
            </div>
            <button type="submit" class="shrink-0 px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
                Save Changes
            </button>
        </div>

        <div class="space-y-6">
            @foreach($groups as $groupName => $keys)
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">{{ $groupName }}</h3>
                    <div class="grid md:grid-cols-2 gap-2.5">
                        @foreach($keys as $key)
                            @php $field = $allFields[$key]; @endphp
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 rounded-lg border {{ $field['locked'] ? 'border-sky-200 bg-sky-50/40' : 'border-slate-200 bg-slate-50/40' }} p-3">
                                <div class="flex items-center gap-2.5 flex-1 min-w-0">
                                    <input type="checkbox" name="fields[{{ $key }}][enabled]" value="1"
                                           @checked($field['enabled']) @disabled($field['locked'])
                                           class="rounded border-slate-300 text-navy-900">
                                    @if($field['locked'])
                                        <input type="hidden" name="fields[{{ $key }}][enabled]" value="1">
                                        <input type="hidden" name="fields[{{ $key }}][required]" value="1">
                                    @endif
                                    <input type="text" name="fields[{{ $key }}][label]" value="{{ $field['label'] }}"
                                           placeholder="{{ $field['default_label'] }}"
                                           class="flex-1 min-w-0 rounded border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-800">
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold shrink-0 {{ $field['locked'] ? 'text-sky-700' : 'text-slate-600' }}">
                                    <input type="checkbox" name="fields[{{ $key }}][required]" value="1"
                                           @checked($field['required']) @disabled($field['locked'])
                                           class="rounded border-slate-300 text-teal-600">
                                    <span>{{ $field['locked'] ? 'Always req.' : 'Required' }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 pt-6 border-t border-slate-200">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Custom Fields (Institution / Industry Specific)</h3>
                    <p class="text-xs text-slate-500">These automatically appear on your Excel import template <strong>and</strong> on the Add/Edit Employee form.</p>
                </div>
                <button type="button" @click="customFields.push({ key: '', label: '', required: false, example: '' })"
                        class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    + Add Custom Field
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(cf, idx) in customFields" :key="idx">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <input type="hidden" :name="`custom_fields[${idx}][key]`" x-model="cf.key">
                        <input type="text" :name="`custom_fields[${idx}][label]`" x-model="cf.label" placeholder="Field label (e.g. TS Number)" class="sm:col-span-5 rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <input type="text" :name="`custom_fields[${idx}][example]`" x-model="cf.example" placeholder="Example value" class="sm:col-span-4 rounded border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <label class="sm:col-span-2 inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <input type="checkbox" :name="`custom_fields[${idx}][required]`" value="1" x-model="cf.required" class="rounded border-slate-300 text-teal-600">
                            <span>Required</span>
                        </label>
                        <button type="button" @click="customFields.splice(idx, 1)" class="sm:col-span-1 text-xs font-semibold text-rose-600 hover:underline text-right">Remove</button>
                    </div>
                </template>
                <p x-show="customFields.length === 0" class="text-xs text-slate-400">No custom fields added yet.</p>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
                Save Fields &amp; Build Template
            </button>
        </div>
    </form>
@endif

{{-- ==================== TAB 2: EXCEL IMPORT TEMPLATE ==================== --}}
@if($tab === 'template')
    @unless($company->template_locked_at)
        <div class="bg-sky-50 border border-sky-200 rounded-xl p-5 mb-6">
            <h2 class="text-sm font-bold text-navy-900">Smart Template Builder — Upload Your Own Excel / CSV</h2>
            <p class="text-xs text-slate-600 mt-0.5 mb-3">Already have a staff spreadsheet? Upload it here. We'll read your column headers, keep your custom columns, prompt you with tick-boxes for any missing mandatory or statutory fields (NRC, TPIN, NAPSA, NHIMA), and lock in your tailored template.</p>
            <form method="POST" action="{{ route('settings.onboarding.analyze-template') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                @csrf
                <input type="file" name="template_file" accept=".xlsx,.csv,.txt" required class="flex-1 rounded-lg border border-sky-300 bg-white px-3 py-2 text-xs">
                <button type="submit" class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold shrink-0">Scan &amp; Build Template →</button>
            </form>
        </div>
    @endunless

    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs uppercase font-semibold text-slate-400">Total Columns</p>
            <p class="text-2xl font-bold text-navy-900 tabular-nums mt-1">{{ $enabledCount }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs uppercase font-semibold text-slate-400">Required Columns (*)</p>
            <p class="text-2xl font-bold text-teal-700 tabular-nums mt-1">{{ $requiredCount }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs uppercase font-semibold text-slate-400">Custom Fields</p>
            <p class="text-2xl font-bold text-accent tabular-nums mt-1">{{ $customCount }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Live Excel Template Preview</h2>
                <p class="text-xs text-slate-500">These are the exact columns inside your downloadable <code>ZamSmart_Employee_Import_Template.xlsx</code> file.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('settings.onboarding.index', ['tab' => 'fields']) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit Columns</a>
                <a href="{{ route('employees.import.template') }}" class="px-4 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">↓ Download .xlsx</a>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-xs text-left">
                <thead class="bg-navy-900 text-white uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2.5">#</th>
                        <th class="px-3 py-2.5">Excel Header</th>
                        <th class="px-3 py-2.5">Source</th>
                        <th class="px-3 py-2.5">Required</th>
                        <th class="px-3 py-2.5">Sample Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(array_values($templateFields) as $i => $tf)
                        <tr>
                            <td class="px-3 py-2 text-slate-400 tabular-nums">{{ $i + 1 }}</td>
                            <td class="px-3 py-2 font-semibold text-slate-900">{{ $tf['label'] }}@if(!empty($tf['required'])) <span class="text-rose-600">*</span>@endif</td>
                            <td class="px-3 py-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ !empty($tf['is_custom']) ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">{{ !empty($tf['is_custom']) ? 'Custom' : 'Standard' }}</span>
                            </td>
                            <td class="px-3 py-2">{{ !empty($tf['required']) ? 'Yes' : 'Optional' }}</td>
                            <td class="px-3 py-2 text-slate-500">{{ ($tf['example'] ?? '') !== '' ? $tf['example'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== TAB 3: DOCUMENT REQUIREMENTS ==================== --}}
@if($tab === 'documents')
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Employee Document Requirements (Upload Prompts)</h2>
            <p class="text-xs text-slate-500">Documents marked <strong>Required</strong> show as an in-app notification upon login. Click any badge to toggle, or click <strong>Edit</strong> to update wording.</p>
        </div>

        <form method="POST" action="{{ route('settings.document-requirements.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
            @csrf
            <div class="md:col-span-4">
                <label class="block font-semibold text-slate-700 mb-1">Document Name *</label>
                <input name="name" required placeholder="e.g. TCZ Practising Certificate" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="md:col-span-6">
                <label class="block font-semibold text-slate-700 mb-1">Instructions for Employee</label>
                <input name="description" placeholder="e.g. Upload a valid PDF or clear photo." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="md:col-span-2 flex items-end">
                <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">+ Add Document</button>
            </div>
            <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="is_required" value="1" checked class="rounded border-slate-300 text-teal-600">
                    <span>Required (prompted in-app on login)</span>
                </label>
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="has_expiry" value="1" class="rounded border-slate-300 text-teal-600">
                    <span>Tracks expiry date</span>
                </label>
            </div>
        </form>

        <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
            @foreach($documentRequirements as $req)
                <div x-data="{ editing: false }" class="p-4 bg-white {{ $req->is_active ? '' : 'opacity-60 bg-slate-50' }}">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-900">{{ $req->name }}</span>
                                <span class="text-[11px] text-slate-400 tabular-nums">{{ $req->employee_documents_count }} {{ Str::plural('employee', $req->employee_documents_count) }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $req->description ?: 'No instructions added.' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_required" value="1"
                                        class="px-2.5 py-1 rounded text-[11px] font-semibold border {{ $req->is_required ? 'bg-teal-50 text-teal-700 border-teal-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $req->is_required ? 'Required' : 'Optional' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_expiry" value="1"
                                        class="px-2.5 py-1 rounded text-[11px] font-semibold border {{ $req->has_expiry ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-white text-slate-400 border-slate-200' }}">
                                    {{ $req->has_expiry ? 'Tracks Expiry' : 'No Expiry' }}
                                </button>
                            </form>
                            <button type="button" @click="editing = !editing" class="px-2.5 py-1 rounded border border-slate-300 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('settings.document-requirements.toggle', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 rounded text-[11px] font-semibold {{ $req->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $req->is_active ? 'Active' : 'Archived' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <form x-show="editing" x-cloak method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-12 gap-3 text-xs">
                        @csrf @method('PATCH')
                        <div class="md:col-span-4">
                            <label class="block font-semibold text-slate-700 mb-1">Document Name</label>
                            <input name="name" required value="{{ $req->name }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </div>
                        <div class="md:col-span-6">
                            <label class="block font-semibold text-slate-700 mb-1">Instructions</label>
                            <input name="description" value="{{ $req->description }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                        </div>
                        <div class="md:col-span-2 flex items-end gap-2">
                            <input type="hidden" name="is_required" value="{{ $req->is_required ? 1 : 0 }}">
                            <input type="hidden" name="has_expiry" value="{{ $req->has_expiry ? 1 : 0 }}">
                            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-navy-900 text-white font-semibold">Save</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
