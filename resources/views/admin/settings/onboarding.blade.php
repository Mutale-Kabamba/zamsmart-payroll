@extends('layouts.app')
@section('title', 'Employee Data & Template Setup — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Employee Data &amp; Excel Template Setup</h1>
        <p class="text-sm text-slate-500">Choose exactly what employee information and documents your organization collects. Your Excel import template is built automatically from these choices.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('employees.import.template') }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
            ↓ Download My Excel Template
        </a>
        <a href="{{ route('settings.benefits.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">
            Health &amp; Pension Schemes →
        </a>
        <a href="{{ route('employees.import.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">
            Import Employees →
        </a>
    </div>
</div>

{{-- Step 0: Industry Starting Presets --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-sm font-bold text-slate-900">Quick Start: Choose an Industry Preset</h2>
    <p class="text-xs text-slate-500 mb-4">Pick the closest match for your organization, then fine-tune any field below.</p>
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

{{-- Step 1: Employee Information Fields --}}
<form method="POST" action="{{ route('settings.onboarding.fields') }}" class="bg-white rounded-xl border border-slate-200 p-6 mb-6"
      x-data="{ customFields: @js($customFields) }">
    @csrf @method('PATCH')

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
        <div>
            <h2 class="text-base font-bold text-slate-900">1. Employee Information Fields</h2>
            <p class="text-xs text-slate-500">First name, Last name, and Basic salary are always required. Rename any label to match your institution (e.g. <em>Staff No</em> → <em>TS / Employee Number</em>).</p>
        </div>
        <button type="submit" class="shrink-0 px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
            Save Fields &amp; Build Template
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

    {{-- Custom Industry Fields --}}
    <div class="mt-8 pt-6 border-t border-slate-200">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Custom Fields (Institution / Industry Specific)</h3>
                <p class="text-xs text-slate-500">Add extra columns your organization tracks (e.g. TS Number, Teaching Subject, Salary Scale, Station Code).</p>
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

    {{-- Live Preview of Excel Template Columns --}}
    <div class="mt-8 pt-6 border-t border-slate-200">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Current Excel Template Columns ({{ count($templateFields) }})</p>
        <div class="flex flex-wrap gap-1.5">
            @foreach($templateFields as $tf)
                <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ !empty($tf['required']) ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $tf['label'] }}@if(!empty($tf['required'])) *@endif
                </span>
            @endforeach
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
            Save Fields &amp; Build Template
        </button>
    </div>
</form>

{{-- Step 2: Employee Document Requirements --}}
<div class="bg-white rounded-xl border border-slate-200 p-6">
    <div class="mb-4">
        <h2 class="text-base font-bold text-slate-900">2. Employee Document Requirements (Upload Prompts)</h2>
        <p class="text-xs text-slate-500">Click <strong>Required / Optional</strong> to control what employees are prompted to upload upon logging into the portal.</p>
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

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Document</th>
                    <th class="px-3 py-2">Requirement</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($documentRequirements as $req)
                    <tr class="{{ $req->is_active ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2">
                            <span class="font-semibold text-slate-900">{{ $req->name }}</span>
                            @if($req->description)<span class="block text-slate-500">{{ $req->description }}</span>@endif
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap space-x-1">
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_required" value="1"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $req->is_required ? 'bg-teal-50 text-teal-700 border-teal-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $req->is_required ? 'Required' : 'Optional' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_expiry" value="1"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $req->has_expiry ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-white text-slate-400 border-slate-200' }}">
                                    {{ $req->has_expiry ? 'Tracks Expiry' : 'No Expiry' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.document-requirements.toggle', $req) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $req->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $req->is_active ? 'Active' : 'Archived' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
