@extends('layouts.app')
@section('title', 'Employees — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Employees & Contracts</h1>
        <p class="text-sm text-slate-500">Manage staff profiles, statutory IDs (TPIN, NAPSA, NHIMA), and active salary contracts.</p>
    </div>
    <div class="flex flex-wrap sm:justify-end gap-2" x-data="{ clearOpen: false }">
        <a href="{{ route('settings.onboarding.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">Data &amp; Templates</a>
        <a href="{{ route('employees.import.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">↑ Import from Excel</a>
        <a href="{{ route('employees.create') }}" class="px-4 py-2 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700">+ Add Employee</a>
        @can('manage-settings')
            @if($employees->isNotEmpty())
                <button type="button" @click="clearOpen = true" class="px-3.5 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-sm font-semibold">Clear All</button>
            @endif
        @endcan

        <div x-show="clearOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" aria-modal="true" role="dialog">
            <div @click="clearOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-6  border border-slate-200 text-left">
                <h2 class="text-lg font-bold text-slate-900">Clear All Employees?</h2>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    This permanently deletes all employees who have <strong>no approved/paid payroll history</strong>. Anyone who already appears in a locked payroll run will be safely <strong>archived</strong> instead to keep statutory records intact.
                </p>
                <form method="POST" action="{{ route('employees.clear-all') }}" class="mt-4 space-y-3">
                    @csrf @method('DELETE')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Type <strong>CLEAR</strong> to confirm</label>
                        <input name="confirm_clear" required pattern="CLEAR" placeholder="CLEAR" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="clearOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Confirm Clear All</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@error('employees')<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>@enderror
@error('confirm_clear')<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>@enderror

@php $pendingBankChanges = \App\Models\BankDetailChange::where('status', 'pending')->count(); @endphp
@if($pendingBankChanges)
    <a href="{{ route('bank-changes.index') }}" class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 hover:bg-amber-100">
        <span><strong>{{ $pendingBankChanges }}</strong> payment detail {{ Str::plural('change', $pendingBankChanges) }} waiting for approval.</span>
        <span class="font-semibold shrink-0">Review →</span>
    </a>
@endif

@php
    $__departments = $employees->pluck('department')->filter()->unique()->sort()->values();
@endphp
<div x-data="{
    q: '',
    dept: '',
    status: '',
    matches(name, staffNo, email, department, st) {
        const s = this.q.trim().toLowerCase();
        if (s && !(name + ' ' + staffNo + ' ' + email).toLowerCase().includes(s)) return false;
        if (this.dept && department !== this.dept) return false;
        if (this.status && st !== this.status) return false;
        return true;
    }
}" class="space-y-3">
    @if($employees->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-3 flex flex-col sm:flex-row gap-2.5">
            <input type="search" x-model="q" placeholder="Search name, staff no., or email…"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400">
            @if($__departments->isNotEmpty())
                <select x-model="dept" class="sm:w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">
                    <option value="">All Departments</option>
                    @foreach($__departments as $__d)
                        <option value="{{ $__d }}">{{ $__d }}</option>
                    @endforeach
                </select>
            @endif
            <select x-model="status" class="sm:w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Archived</option>
            </select>
            <button type="button" x-show="q || dept || status" x-cloak @click="q = ''; dept = ''; status = ''"
                    class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap">
                Reset
            </button>
        </div>
    @endif

@if($employees->isEmpty())
    <x-ui.card>
        <x-ui.empty-state icon="users" title="Add your first employees">
            Add people one at a time, or import everyone at once from an Excel sheet. Each employee needs an active salary contract before they appear on payroll.
            <x-slot:actions>
                <x-ui.button :href="route('employees.create')">+ Add Employee</x-ui.button>
                <x-ui.button variant="secondary" :href="route('employees.import.create')">↑ Import from Excel</x-ui.button>
            </x-slot:actions>
        </x-ui.empty-state>
    </x-ui.card>
@else
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Staff</th>
                <th class="px-4 py-3">Role & Category</th>
                <th class="px-4 py-3">Contract</th>
                <th class="px-4 py-3 text-right">Basic (ZMW)</th>
                <th class="px-4 py-3 text-right">Leave Bal</th>
                <th class="px-4 py-3">Statutory IDs</th>
                <th class="px-4 py-3">Documents</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($employees as $emp)
                <tr x-show="matches(@js($emp->full_name), @js((string) $emp->staff_no), @js((string) $emp->email), @js((string) $emp->department), @js((string) $emp->status))"
                    class="hover:bg-slate-50/70 {{ $emp->status !== 'active' ? 'opacity-60 bg-slate-50/40' : '' }}">
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('employees.show', $emp) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $emp->full_name }}</a>
                            @if($emp->status !== 'active')
                                <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold uppercase">{{ $emp->status === 'inactive' ? 'Archived' : ucfirst($emp->status) }}</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $emp->staff_no }} • {{ $emp->email ?: 'No email' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-slate-800">{{ $emp->job_title }}</div>
                        <div class="text-xs text-slate-500 uppercase">{{ $emp->job_category }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $emp->activeContract?->contract_type === 'fixed_term' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                            {{ str_replace('_', ' ', ucfirst($emp->activeContract?->contract_type ?? 'none')) }}
                        </span>
                        @if($emp->activeContract?->gratuity_rate > 0)
                            @php $__gRate = $emp->activeContract->gratuity_rate > 1 ? $emp->activeContract->gratuity_rate : $emp->activeContract->gratuity_rate * 100; @endphp
                            <div class="text-[11px] text-indigo-600 mt-0.5">{{ number_format($__gRate, 0) }}% Gratuity</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">
                        {{ number_format($emp->activeContract?->basic_salary ?? 0, 2) }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($emp->annual_leave_balance, 1) }}d</td>
                    <td class="px-4 py-3 text-xs">
                        @if($emp->tpin && $emp->napsa_ssn && $emp->nhima_number)
                            <span class="text-emerald-700 font-medium">Complete</span>
                        @else
                            <span class="text-amber-600 font-medium">Incomplete</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                        @php
                            $totalDocs = $emp->documents->count();
                            $approvedDocs = $emp->documents->where('status', 'approved')->count();
                            $toReviewDocs = $emp->documents->where('status', 'uploaded')->count();
                        @endphp
                        @if($totalDocs === 0)
                            <span class="text-slate-400">None</span>
                        @else
                            <span class="font-medium {{ $approvedDocs === $totalDocs ? 'text-emerald-700' : 'text-slate-700' }}">
                                {{ $approvedDocs }}/{{ $totalDocs }} verified
                            </span>
                            @if($toReviewDocs > 0)
                                <span class="ml-1 px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">{{ $toReviewDocs }} review</span>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5" x-data="{
                            open: false,
                            top: 0,
                            left: 0,
                            toggle(btn) {
                                if (this.open) { this.open = false; return; }
                                const r = btn.getBoundingClientRect();
                                const menuW = 192;
                                const estH = 260;
                                this.left = Math.max(8, Math.min(window.innerWidth - menuW - 8, r.right - menuW));
                                this.top = (r.bottom + estH > window.innerHeight) ? Math.max(8, r.top - estH) : r.bottom + 6;
                                this.open = true;
                            }
                        }" @keydown.escape.window="open = false" @scroll.window="open = false">
                            <a href="{{ route('employees.show', $emp) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-navy-900">
                                View
                            </a>
                            <button type="button" @click="toggle($el)" aria-label="More actions"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z"/>
                                </svg>
                            </button>

                            <template x-teleport="body">
                                <div x-show="open" x-cloak @click.outside="open = false"
                                     :style="'top:' + top + 'px; left:' + left + 'px;'"
                                     class="fixed z-50 w-48 rounded-xl border border-slate-200 bg-white py-1.5 text-left text-xs">
                                    <a href="{{ route('employees.show', $emp) }}" class="block px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-medium">View Profile</a>
                                    <a href="{{ route('employees.edit', $emp) }}" class="block px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-medium">Edit Details</a>
                                    <a href="{{ route('employees.documents.index', $emp) }}" class="flex items-center justify-between px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-medium">
                                        <span>Documents</span>
                                        @if($toReviewDocs > 0)
                                            <span class="px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">{{ $toReviewDocs }}</span>
                                        @endif
                                    </a>
                                    <a href="{{ route('employees.contracts.index', $emp) }}" class="block px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-medium">Contracts</a>
                                    <a href="{{ route('employees.exit-settlement.index', ['employee_id' => $emp->id]) }}" class="block px-3.5 py-2 text-slate-700 hover:bg-slate-50 font-medium">Exit &amp; Gratuity</a>
                                    @can('manage-settings')
                                        <div class="my-1 border-t border-slate-100"></div>
                                        <form method="POST" action="{{ route('employees.archive', $emp) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-medium hover:bg-slate-50 {{ $emp->status === 'active' ? 'text-amber-700' : 'text-emerald-700' }}">
                                                {{ $emp->status === 'active' ? 'Archive Employee' : 'Restore Employee' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('employees.destroy', $emp) }}" data-confirm="Permanently delete {{ $emp->full_name }}? This cannot be undone.">
                                            @csrf @method('DELETE')
                                            <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-medium text-rose-600 hover:bg-rose-50">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </template>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
</div>
@endsection
