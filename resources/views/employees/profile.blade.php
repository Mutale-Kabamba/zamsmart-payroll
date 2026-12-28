@extends('layouts.app')
@section('title', $employee->full_name.' — Profile')

@section('content')
@php
    $isAdmin = $mode === 'admin';
    $statusStyle = match ($employee->status) {
        'active' => 'bg-teal-50 text-teal-800 border-teal-200',
        'archived' => 'bg-slate-100 text-slate-600 border-slate-200',
        default => 'bg-amber-50 text-amber-800 border-amber-200',
    };
    $whatsappDigits = preg_replace('/\D+/', '', (string) $employee->whatsapp_phone);
    if ($whatsappDigits && str_starts_with($whatsappDigits, '0')) {
        $whatsappDigits = '260'.substr($whatsappDigits, 1);
    }
    $backUrl = $isAdmin ? route('employees.index') : route('portal.index');
    $backLabel = $isAdmin ? '← Employees' : '← Home';
@endphp

<div class="max-w-6xl mx-auto space-y-5" x-data="{
    tab: 'overview',
    copied: '',
    copy(val, key) {
        if (!val) return;
        navigator.clipboard?.writeText(val);
        this.copied = key;
        setTimeout(() => this.copied = '', 1400);
    },
    editing: null,
    saving: false,
    toast: '',
    toastTone: 'teal',
    showToast(msg, tone = 'teal') {
        this.toast = msg;
        this.toastTone = tone;
        setTimeout(() => this.toast = '', 2600);
    },
    async saveSection(url, formEl) {
        this.saving = true;
        try {
            const fd = new FormData(formEl);
            const payload = {};
            fd.forEach((v, k) => { if (k !== '_token' && k !== '_method') payload[k] = v; });
            const res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Could not save changes.');
            this.editing = null;
            this.showToast(data.message || 'Saved.');
            setTimeout(() => window.location.reload(), 550);
        } catch (e) {
            this.showToast(e.message, 'rose');
        } finally {
            this.saving = false;
        }
    }
}">
    {{-- Toast Notification --}}
    <div x-show="toast" x-cloak
         class="fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-lg border text-sm font-medium"
         :class="toastTone === 'rose' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-teal-50 text-teal-800 border-teal-200'"
         x-text="toast"></div>

    {{-- Header Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ $backUrl }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 whitespace-nowrap">
                {{ $backLabel }}
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 truncate">{{ $employee->full_name }}</h1>
                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $statusStyle }}">
                        {{ ucfirst($employee->status ?? 'active') }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5 truncate">
                    {{ $employee->job_title ?: 'Employee' }}@if($employee->department) · {{ $employee->department }}@endif @if($employee->staff_no) · {{ $employee->staff_no }}@endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($isAdmin)
                <a href="{{ route('employees.edit', $employee) }}" class="px-3.5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold whitespace-nowrap">
                    Edit Full Form
                </a>
                <a href="{{ route('employees.exit-settlement.index', ['employee_id' => $employee->id]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 whitespace-nowrap">
                    Exit &amp; Gratuity
                </a>
                <a href="{{ route('employees.documents.index', $employee) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 whitespace-nowrap">
                    Documents
                </a>
            @else
                <a href="{{ route('portal.letters.employment') }}" class="px-3.5 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold whitespace-nowrap">
                    Employment Letter PDF
                </a>
                <a href="{{ route('portal.p9', now()->format('Y')) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 whitespace-nowrap">
                    {{ now()->format('Y') }} P9 Tax PDF
                </a>
                <a href="{{ route('portal.requests') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 whitespace-nowrap">
                    Request Change
                </a>
            @endif
        </div>
    </div>

    {{-- 2-Column Responsive Split --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- Left Identity Rail --}}
        <aside class="lg:col-span-4 space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
                {{-- Portrait Photo + Upload --}}
                <div class="flex flex-col items-center text-center">
                    <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 flex items-center justify-center">
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $employee->full_name }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-4xl font-bold text-navy-900 tracking-wide">{{ $employee->initials() }}</span>
                        @endif
                    </div>

                    <form method="POST"
                          action="{{ $isAdmin ? route('employees.avatar', $employee) : route('portal.profile.avatar') }}"
                          enctype="multipart/form-data"
                          class="mt-3">
                        @csrf
                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 cursor-pointer">
                            <span>{{ $avatarUrl ? 'Change Photo' : 'Upload Photo' }}</span>
                            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                    @error('avatar')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror

                    <h2 class="text-base font-bold text-slate-900 mt-3">{{ $employee->full_name }}</h2>
                    <p class="text-xs text-slate-500">{{ $employee->job_title ?: 'Staff Member' }}</p>
                </div>

                {{-- Compact Key Details with One-Click Copy --}}
                <div class="divide-y divide-slate-100 text-sm border-t border-slate-100">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">Staff ID</span>
                        <span class="text-xs font-semibold text-slate-900 font-mono">{{ $employee->staff_no ?: '—' }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">Joined</span>
                        <span class="text-xs font-semibold text-slate-900">
                            {{ $employee->hire_date ? \Carbon\Carbon::parse($employee->hire_date)->format('d M Y') : '—' }}
                        </span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">Tenure</span>
                        <span class="text-xs font-semibold text-slate-900">{{ $employee->tenureLabel() }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2 min-w-0">
                        <span class="text-xs text-slate-500 shrink-0">Email</span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-xs font-medium text-slate-900 truncate">{{ $employee->email ?: '—' }}</span>
                            @if ($employee->email)
                                <button type="button" @click="copy(@js($employee->email), 'email')" class="text-[11px] font-medium text-teal-700 hover:text-teal-900 shrink-0" x-text="copied === 'email' ? 'Copied' : 'Copy'"></button>
                            @endif
                        </div>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2 min-w-0">
                        <span class="text-xs text-slate-500 shrink-0">Phone</span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-xs font-medium text-slate-900 truncate">{{ $employee->whatsapp_phone ?: '—' }}</span>
                            @if ($employee->whatsapp_phone)
                                <button type="button" @click="copy(@js($employee->whatsapp_phone), 'phone')" class="text-[11px] font-medium text-teal-700 hover:text-teal-900 shrink-0" x-text="copied === 'phone' ? 'Copied' : 'Copy'"></button>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($whatsappDigits)
                    <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener"
                       class="w-full inline-flex items-center justify-center px-3.5 py-2 rounded-lg border border-teal-200 bg-teal-50 hover:bg-teal-100 text-xs font-semibold text-teal-800">
                        Message on WhatsApp
                    </a>
                @endif
            </div>

            {{-- Contracts & Documents Rail --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">Contracts &amp; Documents</h3>
                    <a href="{{ $isAdmin ? route('employees.documents.index', $employee) : route('portal.documents') }}" class="text-xs font-medium text-teal-700 hover:text-teal-900">View all →</a>
                </div>
                @if ($contracts->isEmpty() && $employee->documents->isEmpty())
                    <p class="text-xs text-slate-500">No contracts or documents uploaded yet.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($contracts->take(2) as $c)
                            <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-800 truncate">{{ $c->title ?? 'Employment Contract' }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $c->status === 'accepted' ? 'bg-teal-50 text-teal-800' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $c->status === 'accepted' ? 'Signed' : 'Pending' }}
                                </span>
                            </div>
                        @endforeach
                        @foreach ($employee->documents->take(3) as $doc)
                            <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                <span class="text-slate-700 truncate">{{ $doc->title ?: ($doc->requirement?->name ?? 'Document') }}</span>
                                <span class="text-[11px] text-slate-500 whitespace-nowrap">{{ ucfirst($doc->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </aside>

        {{-- Right Statistics, Checklist & Quick-Edit Canvas --}}
        <section class="lg:col-span-8 space-y-4">
            {{-- Clean Navigation Tabs --}}
            <div class="flex flex-wrap gap-1.5 bg-white rounded-xl border border-slate-200 p-1.5">
                @php
                    $tabs = [
                        'overview' => 'Overview',
                        'pay' => 'Pay & Slips',
                        'leave' => 'Leave & Loans',
                        'docs' => 'Documents',
                    ];
                @endphp
                @foreach ($tabs as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap"
                            :class="tab === '{{ $key }}' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:bg-slate-100'">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- TAB: OVERVIEW --}}
            <div x-show="tab === 'overview'" class="space-y-4">
                {{-- Compensation Split Bar (Payroll-permitted staff + own employee only) --}}
                @if ($canViewPay)
                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Monthly Gross Payout</p>
                                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums mt-0.5">K{{ number_format($monthlyGross, 2) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-4 text-xs text-slate-600">
                                <span><span class="inline-block w-2 h-2 rounded-full bg-navy-900 mr-1"></span>Basic: <strong class="text-slate-900 tabular-nums">K{{ number_format($basicSalary, 2) }}</strong></span>
                                <span><span class="inline-block w-2 h-2 rounded-full bg-teal-600 mr-1"></span>Allowances: <strong class="text-slate-900 tabular-nums">K{{ number_format($allowances, 2) }}</strong></span>
                            </div>
                        </div>

                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden flex">
                            <div class="h-full bg-navy-900" style="width: {{ $basicPct }}%"></div>
                            <div class="h-full bg-teal-600" style="width: {{ max(0, 100 - $basicPct) }}%"></div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                                <p class="text-xs text-slate-500">Leave Balance</p>
                                <p class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">{{ number_format((float) $employee->annual_leave_balance, 1) }} days</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                                <p class="text-xs text-slate-500">Active Loan Balance</p>
                                <p class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">K{{ number_format($activeLoanBalance, 2) }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                                <p class="text-xs text-slate-500">Contract Type</p>
                                <p class="text-sm font-bold text-slate-900 mt-0.5">{{ ucfirst(str_replace('_', ' ', $contract?->contract_type ?? 'permanent')) }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <p class="text-xs text-slate-500">Leave Balance</p>
                            <p class="text-lg font-bold text-slate-900 tabular-nums mt-0.5">{{ number_format((float) $employee->annual_leave_balance, 1) }} days</p>
                        </div>
                        <div class="bg-white rounded-xl border border-slate-200 p-4">
                            <p class="text-xs text-slate-500">Tenure</p>
                            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $employee->tenureLabel() }}</p>
                        </div>
                    </div>
                @endif

                {{-- Profile Completeness Checklist --}}
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Profile Completeness</h3>
                            <p class="text-xs text-slate-500">{{ $completeness['completed'] }} of {{ $completeness['total'] }} essential items ready</p>
                        </div>
                        <span class="text-sm font-bold text-slate-900 tabular-nums">{{ $completeness['pct'] }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-teal-600" style="width: {{ $completeness['pct'] }}%"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 pt-1">
                        @foreach ($completeness['items'] as $item)
                            <div class="flex items-center gap-2 text-xs px-2.5 py-1.5 rounded-lg border {{ $item['done'] ? 'border-teal-200 bg-teal-50/50 text-teal-800' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                                <span class="font-bold">{{ $item['done'] ? '✓' : '○' }}</span>
                                <span>{{ $item['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Employment & Team Card (Admin Quick Edit) --}}
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">Employment &amp; Team</h3>
                        @if ($isAdmin)
                            <button type="button" @click="editing = editing === 'job' ? null : 'job'" class="text-xs font-semibold text-teal-700 hover:text-teal-900" x-text="editing === 'job' ? 'Cancel' : 'Quick Edit'"></button>
                        @endif
                    </div>

                    <div x-show="editing !== 'job'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div><p class="text-xs text-slate-500">Job Title</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->job_title ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">Department</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->department ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">Job Category</p><p class="font-medium text-slate-900 mt-0.5">{{ ucfirst($employee->job_category ?? 'general') }}</p></div>
                        <div><p class="text-xs text-slate-500">Line Manager</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->reportsTo?->full_name ?: 'None assigned' }}</p></div>
                        <div><p class="text-xs text-slate-500">Work Schedule</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->workSchedule?->name ?: 'Company default' }}</p></div>
                        <div><p class="text-xs text-slate-500">Direct Reports</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->directReports->count() }}</p></div>
                    </div>

                    @if ($isAdmin)
                        <form x-show="editing === 'job'" x-cloak @submit.prevent="saveSection(@js(route('employees.quick-update', $employee)), $el)" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Job Title</label>
                                <input type="text" name="job_title" value="{{ $employee->job_title }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Department</label>
                                @include('admin.employees._department-picker', ['value' => $employee->department])
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Job Category</label>
                                <select name="job_category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    @foreach(['domestic', 'general', 'shop', 'skilled', 'management'] as $cat)
                                        <option value="{{ $cat }}" @selected($employee->job_category === $cat)>{{ ucfirst($cat) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Line Manager</label>
                                <select name="reports_to_employee_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">None</option>
                                    @foreach($managers as $mgr)
                                        <option value="{{ $mgr->id }}" @selected($employee->reports_to_employee_id === $mgr->id)>{{ $mgr->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Work Schedule</label>
                                <select name="work_schedule_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">Company default</option>
                                    @foreach($schedules as $sch)
                                        <option value="{{ $sch->id }}" @selected($employee->work_schedule_id === $sch->id)>{{ $sch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2 flex justify-end gap-2 pt-1">
                                <button type="button" @click="editing = null" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700">Cancel</button>
                                <button type="submit" :disabled="saving" class="px-4 py-2 rounded-lg bg-navy-900 text-white text-xs font-semibold disabled:opacity-50" x-text="saving ? 'Saving…' : 'Save Changes'"></button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- Personal, Statutory & Contact Card --}}
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">Contact &amp; Statutory IDs</h3>
                        <button type="button" @click="editing = editing === 'ids' ? null : 'ids'" class="text-xs font-semibold text-teal-700 hover:text-teal-900" x-text="editing === 'ids' ? 'Cancel' : '{{ $isAdmin ? 'Quick Edit' : 'Update Phone' }}'"></button>
                    </div>

                    <div x-show="editing !== 'ids'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                        <div><p class="text-xs text-slate-500">Email</p><p class="font-medium text-slate-900 mt-0.5 truncate">{{ $employee->email ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">Phone / WhatsApp</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->whatsapp_phone ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">NRC Number</p><p class="font-medium text-slate-900 mt-0.5 font-mono">{{ $employee->nrc_number ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">TPIN</p><p class="font-medium text-slate-900 mt-0.5 font-mono">{{ $employee->tpin ?: '—' }}</p></div>
                        <div><p class="text-xs text-slate-500">NAPSA SSN</p><p class="font-medium text-slate-900 mt-0.5 font-mono">{{ $employee->napsa_exempt ? 'Exempt' : ($employee->napsa_ssn ?: '—') }}</p></div>
                        <div><p class="text-xs text-slate-500">NHIMA Number</p><p class="font-medium text-slate-900 mt-0.5 font-mono">{{ $employee->nhima_number ?: '—' }}</p></div>
                    </div>

                    @if ($isAdmin)
                        <form x-show="editing === 'ids'" x-cloak @submit.prevent="saveSection(@js(route('employees.quick-update', $employee)), $el)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">Email</label><input type="email" name="email" value="{{ $employee->email }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">Phone / WhatsApp</label><input type="text" name="whatsapp_phone" value="{{ $employee->whatsapp_phone }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">NRC Number</label><input type="text" name="nrc_number" value="{{ $employee->nrc_number }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">TPIN</label><input type="text" name="tpin" value="{{ $employee->tpin }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">NAPSA SSN</label><input type="text" name="napsa_ssn" value="{{ $employee->napsa_ssn }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-medium text-slate-700 mb-1">NHIMA Number</label><input type="text" name="nhima_number" value="{{ $employee->nhima_number }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                            <div class="sm:col-span-2 lg:col-span-3 flex justify-end gap-2 pt-1">
                                <button type="button" @click="editing = null" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700">Cancel</button>
                                <button type="submit" :disabled="saving" class="px-4 py-2 rounded-lg bg-navy-900 text-white text-xs font-semibold disabled:opacity-50" x-text="saving ? 'Saving…' : 'Save Changes'"></button>
                            </div>
                        </form>
                    @else
                        <form x-show="editing === 'ids'" x-cloak @submit.prevent="saveSection(@js(route('portal.profile.contact')), $el)" class="flex flex-col sm:flex-row gap-3 items-end">
                            <div class="flex-1 w-full">
                                <label class="block text-xs font-medium text-slate-700 mb-1">Phone / WhatsApp Number</label>
                                <input type="text" name="whatsapp_phone" value="{{ $employee->whatsapp_phone }}" placeholder="+260 97..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="flex gap-2">
                                <button type="button" @click="editing = null" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700">Cancel</button>
                                <button type="submit" :disabled="saving" class="px-4 py-2 rounded-lg bg-navy-900 text-white text-xs font-semibold disabled:opacity-50" x-text="saving ? 'Saving…' : 'Save Phone'"></button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- Payment Details Card --}}
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">Payment Details</h3>
                        @if (! $isAdmin)
                            <a href="{{ route('portal.requests') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Request Change →</a>
                        @else
                            <a href="{{ route('employees.edit', $employee) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Edit Bank / MoMo →</a>
                        @endif
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        <div><p class="text-xs text-slate-500">Method</p><p class="font-medium text-slate-900 mt-0.5">{{ ucfirst(str_replace('_', ' ', $employee->payment_method ?? 'bank')) }}</p></div>
                        @if (($employee->payment_method ?? 'bank') !== 'cash')
                            <div><p class="text-xs text-slate-500">Bank / Provider</p><p class="font-medium text-slate-900 mt-0.5">{{ $employee->bank_name ?: '—' }}</p></div>
                            <div><p class="text-xs text-slate-500">Account / MoMo No.</p><p class="font-medium text-slate-900 mt-0.5 font-mono">{{ $employee->bank_account_no ?: '—' }}</p></div>
                        @endif
                    </div>
                </div>

                {{-- Security: WhatsApp Phone Verification & Document Unlock Code (PDF Lock) --}}
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Security &amp; PDF Document Lock</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Protect payslips, P9 tax certificates, and official letters with your own unlock code.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if (! $isAdmin)
                                <a href="{{ route('profile.show') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900 whitespace-nowrap">Password &amp; 2FA →</a>
                            @endif
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $employee->hasDocumentLock() ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $employee->hasDocumentLock() ? 'PDFs Locked' : 'Unlocked' }}
                            </span>
                        </div>
                    </div>

                    @if (! $isAdmin)
                        <form method="POST" action="{{ route('portal.profile.document-lock') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">{{ $employee->hasDocumentLock() ? 'New Unlock Code' : 'Set Unlock Code' }}</label>
                                <input type="password" name="unlock_code" minlength="4" maxlength="32" placeholder="4–32 chars/digits" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @error('unlock_code')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Confirm Code</label>
                                <input type="password" name="unlock_code_confirmation" minlength="4" maxlength="32" placeholder="Repeat code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">Save Code</button>
                                @if ($employee->hasDocumentLock())
                                    <button type="submit" name="remove_lock" value="1" class="px-3 py-2 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Remove</button>
                                @endif
                            </div>
                        </form>

                        {{-- WhatsApp OTP Phone Verification --}}
                        <div class="border-t border-slate-100 pt-4 space-y-2.5" x-data="{
                            phone: @js((string) $employee->whatsapp_phone),
                            otpSent: false,
                            code: '',
                            busy: false,
                            msg: '',
                            err: '',
                            async sendOtp() {
                                this.busy = true; this.msg = ''; this.err = '';
                                try {
                                    const res = await fetch(@js(route('profile.phone.send-otp')), {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                        body: JSON.stringify({ phone: this.phone }),
                                    });
                                    const d = await res.json();
                                    if (!res.ok) throw new Error(d.error || d.message || 'Could not send OTP.');
                                    this.otpSent = true; this.msg = '6-digit code sent to your WhatsApp.';
                                } catch (e) { this.err = e.message; } finally { this.busy = false; }
                            },
                            async verifyOtp() {
                                this.busy = true; this.msg = ''; this.err = '';
                                try {
                                    const res = await fetch(@js(route('profile.phone.verify-otp')), {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                        body: JSON.stringify({ code: this.code }),
                                    });
                                    const d = await res.json();
                                    if (!res.ok) throw new Error(d.error || d.message || 'Invalid code.');
                                    this.msg = 'Phone verified!'; this.otpSent = false;
                                    setTimeout(() => window.location.reload(), 600);
                                } catch (e) { this.err = e.message; } finally { this.busy = false; }
                            }
                        }">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-700">WhatsApp Phone Verification</span>
                                @if ($employee->user?->phone_verified_at)
                                    <span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200 text-[11px] font-semibold">Verified ✓</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold">Unverified</span>
                                @endif
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" x-model="phone" placeholder="+260971234567" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button type="button" @click="sendOtp()" :disabled="busy || !phone" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800 whitespace-nowrap disabled:opacity-50">
                                    Send WhatsApp OTP
                                </button>
                            </div>
                            <div x-show="otpSent" x-cloak class="flex flex-col sm:flex-row gap-2">
                                <input type="text" x-model="code" maxlength="6" placeholder="Enter 6-digit code" class="sm:w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                                <button type="button" @click="verifyOtp()" :disabled="busy || code.length !== 6" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold disabled:opacity-50">
                                    Verify Code
                                </button>
                            </div>
                            <p x-show="msg" x-cloak x-text="msg" class="text-xs text-teal-700"></p>
                            <p x-show="err" x-cloak x-text="err" class="text-xs text-rose-600"></p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- TAB: PAY & SLIPS --}}
            <div x-show="tab === 'pay'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                <h3 class="text-sm font-semibold text-slate-900">Recent Payslips</h3>
                @if (! $canViewPay)
                    <p class="text-sm text-slate-500">Pay details are restricted to payroll-permitted staff.</p>
                @elseif ($recentPayslips->isEmpty())
                    <p class="text-sm text-slate-500">No approved payslips yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="border-b border-slate-200">
                                <tr>
                                    <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Period</th>
                                    <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Gross</th>
                                    <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Deductions</th>
                                    <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Net Pay</th>
                                    <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">PDF</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentPayslips as $slip)
                                    <tr>
                                        <td class="py-2.5 font-medium text-slate-900">{{ $slip->payrollRun?->period }}</td>
                                        <td class="py-2.5 text-right tabular-nums text-slate-700">K{{ number_format((float) $slip->gross_pay, 2) }}</td>
                                        <td class="py-2.5 text-right tabular-nums text-slate-700">K{{ number_format((float) $slip->total_deductions, 2) }}</td>
                                        <td class="py-2.5 text-right tabular-nums font-semibold text-slate-900">K{{ number_format((float) $slip->net_pay, 2) }}</td>
                                        <td class="py-2.5 text-right">
                                            <a href="{{ route('payslips.download', $slip) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Download</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- TAB: LEAVE & LOANS --}}
            <div x-show="tab === 'leave'" x-cloak class="space-y-4">
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <h3 class="text-sm font-semibold text-slate-900">Recent Leave Requests</h3>
                    @if ($leaveRequests->isEmpty())
                        <p class="text-sm text-slate-500">No leave requests recorded.</p>
                    @else
                        <div class="divide-y divide-slate-100 text-sm">
                            @foreach ($leaveRequests as $lr)
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ ucfirst(str_replace('_', ' ', $lr->leave_type)) }} · {{ $lr->days }} day(s)</p>
                                        <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($lr->start_date)->format('d M Y') }} – {{ \Carbon\Carbon::parse($lr->end_date)->format('d M Y') }}</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ ucfirst($lr->status) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($canViewPay)
                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                        <h3 class="text-sm font-semibold text-slate-900">Loans &amp; Advances</h3>
                        @if ($loans->isEmpty())
                            <p class="text-sm text-slate-500">No loans or advances on record.</p>
                        @else
                            <div class="divide-y divide-slate-100 text-sm">
                                @foreach ($loans as $ln)
                                    <div class="py-2.5 flex items-center justify-between gap-2">
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $ln->typeLabel() }}</p>
                                            <p class="text-xs text-slate-500">Balance: K{{ number_format((float) $ln->balance, 2) }} · Instalment: K{{ number_format((float) $ln->instalment, 2) }}</p>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $ln->statusLabel() }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- TAB: DOCUMENTS --}}
            <div x-show="tab === 'docs'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">All Documents &amp; Contracts</h3>
                    <a href="{{ $isAdmin ? route('employees.documents.index', $employee) : route('portal.documents') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">Manage Documents →</a>
                </div>
                @if ($contracts->isEmpty() && $employee->documents->isEmpty())
                    <p class="text-sm text-slate-500">No documents found.</p>
                @else
                    <div class="divide-y divide-slate-100 text-sm">
                        @foreach ($contracts as $c)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-900">{{ $c->title ?? 'Employment Contract' }}</span>
                                <span class="text-xs text-slate-600">{{ ucfirst($c->status) }}</span>
                            </div>
                        @endforeach
                        @foreach ($employee->documents as $doc)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <span class="text-slate-800">{{ $doc->title ?: ($doc->requirement?->name ?? 'Document') }}</span>
                                <span class="text-xs text-slate-500">{{ ucfirst($doc->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
