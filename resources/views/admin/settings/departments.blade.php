@extends('layouts.app')
@section('title', 'Departments — ZamSmart Payroll')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
            <h1 class="text-2xl font-bold text-slate-900">Departments</h1>
            <p class="text-sm text-slate-500 mt-0.5">Configure your organisation's departments once — they automatically populate Employee forms, Self-Onboarding, and reports.</p>
        </div>
        <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 self-start sm:self-auto">← Employees</a>
    </div>

    {{-- Add Custom Department --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Add Custom Department</h2>
        <form method="POST" action="{{ route('settings.departments.store') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            @csrf
            <div class="flex-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Department Name *</label>
                <input type="text" name="name" required maxlength="100" placeholder="e.g. Field Operations, Risk & Audit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:w-36">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Code <span class="text-slate-400">(optional)</span></label>
                <input type="text" name="code" maxlength="20" placeholder="e.g. RISK" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold whitespace-nowrap">
                + Add Department
            </button>
        </form>
    </div>

    {{-- One-Click Standard Common Departments --}}
    @if (! empty($availableStandards))
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Quick-Add Standard Departments</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Click any common department to add it instantly, or add all at once.</p>
                </div>
                <form method="POST" action="{{ route('settings.departments.standards') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800 whitespace-nowrap">
                        + Add All ({{ count($availableStandards) }})
                    </button>
                </form>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($availableStandards as $stdName => $stdCode)
                    <form method="POST" action="{{ route('settings.departments.standards') }}">
                        @csrf
                        <input type="hidden" name="names[]" value="{{ $stdName }}">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 transition-colors">
                            <span>+ {{ $stdName }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Active Organization Departments --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Your Organisation's Departments ({{ $departments->count() }})</h2>
        </div>

        @if ($departments->isEmpty())
            <div class="p-6 text-sm text-slate-500">
                No custom departments saved yet. Until you add your own above, Employee forms will show the standard preset list.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Department</th>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Code</th>
                            <th class="px-4 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Active Staff</th>
                            <th class="px-4 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Status</th>
                            <th class="px-4 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($departments as $dept)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $dept->name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $dept->code ?: '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ (int) ($staffCounts[$dept->name] ?? 0) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $dept->is_active ? 'bg-teal-50 text-teal-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $dept->is_active ? 'Active' : 'Hidden' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <form method="POST" action="{{ route('settings.departments.toggle', $dept) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-slate-700 hover:text-navy-900">
                                            {{ $dept->is_active ? 'Hide' : 'Show' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('settings.departments.destroy', $dept) }}" class="inline" onsubmit="return confirm('Remove this department? Existing employees keep their department name.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-700 hover:text-rose-900">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
