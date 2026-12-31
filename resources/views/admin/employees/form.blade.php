@extends('layouts.app')
@section('title', ($employee->exists ? 'Edit' : 'Add') . ' Employee — ZamSmart Payroll')

@section('content')
@php
    $initialEarnings = $contract->recurring_earnings ?? [];
    if (empty($initialEarnings)) {
        if (($contract->other_taxable_allowances ?? 0) > 0) {
            $initialEarnings[] = ['code' => 'OTHER_TAXABLE', 'name' => 'Other Taxable Allowances', 'calculation_type' => 'fixed', 'rate' => (float) $contract->other_taxable_allowances, 'quantity' => 1, 'is_taxable' => true, 'is_pro_rata' => true];
        }
        if (($contract->non_taxable_allowances ?? 0) > 0) {
            $initialEarnings[] = ['code' => 'NON_TAXABLE', 'name' => 'Non-Taxable Allowances', 'calculation_type' => 'fixed', 'rate' => (float) $contract->non_taxable_allowances, 'quantity' => 1, 'is_taxable' => false, 'is_pro_rata' => false];
        }
    }
    $initialDeductions = collect($contract->recurring_deductions ?? [])->map(fn ($d) => [
        'pay_component_id' => $d['pay_component_id'] ?? null,
        'code' => $d['code'] ?? null,
        'name' => $d['name'] ?? '',
        'calculation_type' => $d['calculation_type'] ?? 'fixed',
        'rate' => (float) ($d['rate'] ?? $d['amount'] ?? 0),
        'quantity' => (float) ($d['quantity'] ?? 1),
        'consent_signed' => (bool) ($d['consent_signed'] ?? true),
    ])->values()->all();

    $catalogJs = ($payComponents ?? collect())->map(fn ($c) => [
        'id' => $c->id,
        'code' => $c->code,
        'name' => $c->name,
        'category' => $c->category,
        'calculation_type' => $c->calculation_type,
        'default_value' => (float) $c->default_value,
        'is_taxable' => (bool) $c->is_taxable,
        'is_pro_rata' => (bool) $c->is_pro_rata,
    ])->values()->all();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $employee->exists ? "Edit {$employee->full_name}" : 'Add New Employee' }}</h1>
        <p class="text-sm text-slate-500">Profile, statutory identifiers, salary contract, and Section 68 deduction consent.</p>
    </div>
    <div class="flex flex-wrap items-center sm:justify-end gap-3">
        @if($employee->exists && $employee->user)
            <form method="POST" action="{{ route('employees.resend-login', $employee) }}"
                  data-confirm="Send {{ $employee->first_name }} a new temporary password by email? Their current password will stop working.">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-lg border border-teal-600 text-teal-700 hover:bg-teal-50 text-xs font-semibold">Resend login details</button>
            </form>
        @endif
        @if($employee->exists)
            <a href="{{ route('employees.documents.index', $employee) }}" class="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold">Manage Documents →</a>
            <a href="{{ route('employees.contracts.index', $employee) }}" class="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold">Written Contracts →</a>
        @endif
        <a href="{{ route('employees.index') }}" class="text-sm text-slate-600 hover:underline">← Back to Employees</a>
    </div>
</div>

@if($errors->has('portal'))
    <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('portal') }}</div>
@endif

<form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}" class="space-y-6">
    @csrf
    @if($employee->exists) @method('PUT') @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">1. Personal & Statutory Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Staff No *</label>
                <input name="staff_no" value="{{ old('staff_no', $employee->staff_no) }}" @if($employee->exists) required @endif class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @unless($employee->exists)
                    <p class="mt-1 text-[11px] text-slate-500">Next number suggested automatically — change it if you use your own.</p>
                @endunless
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                <input name="first_name" value="{{ old('first_name', $employee->first_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                <input name="last_name" value="{{ old('last_name', $employee->last_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NRC Number</label>
                <input name="nrc_number" value="{{ old('nrc_number', $employee->nrc_number) }}" data-zs-validate="nrc" placeholder="123456/10/1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA TPIN</label>
                <input name="tpin" value="{{ old('tpin', $employee->tpin) }}" data-zs-validate="tpin" placeholder="1001234567" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA SSN</label>
                <input name="napsa_ssn" value="{{ old('napsa_ssn', $employee->napsa_ssn) }}" data-zs-validate="ssn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Number</label>
                <input name="nhima_number" value="{{ old('nhima_number', $employee->nhima_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            {{-- Legal NAPSA Exemption (Pre-2000 PSPF/LASF, Forces, Statutory/Diplomatic Orders) --}}
            <div class="sm:col-span-2 lg:col-span-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3"
                 x-data="{
                     exempt: @js((bool) old('napsa_exempt', $employee->napsa_exempt)),
                     category: @js((string) old('napsa_exemption_category', $employee->napsa_exemption_category ?? '')),
                     joinedAt: @js(old('napsa_exemption_scheme_joined_at', $employee->napsa_exemption_scheme_joined_at?->format('Y-m-d') ?? '')),
                 }">
                <label class="inline-flex items-start gap-2.5 cursor-pointer text-xs text-slate-800">
                    <input type="checkbox" name="napsa_exempt" value="1" x-model="exempt" class="mt-0.5 rounded border-slate-300">
                    <span>
                        <strong class="block font-semibold text-slate-900">Exempt from NAPSA (legal statutory exemption only)</strong>
                        <span class="text-slate-500">Only pre-Feb 2000 PSPF/LASF members, Defence Force, accredited diplomats, or formal Exemption Order holders qualify. Private occupational schemes and OPS (2026) do <strong>not</strong> exempt staff from NAPSA.</span>
                    </span>
                </label>

                <div x-show="exempt" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Exemption Category</label>
                        <select name="napsa_exemption_category" x-model="category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Select category…</option>
                            @foreach(\App\Models\Employee::NAPSA_EXEMPTION_CATEGORIES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Exemption / Fund Reference #</label>
                        <input name="napsa_exemption_ref" value="{{ old('napsa_exemption_ref', $employee->napsa_exemption_ref) }}" placeholder="e.g. PSPF-1996-0412"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Date Joined Statutory Scheme</label>
                        <input type="date" name="napsa_exemption_scheme_joined_at" x-model="joinedAt"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>

                    <div x-show="['pspf_pre_2000', 'lasf_pre_2000'].includes(category) && joinedAt && joinedAt >= '2000-02-01'" x-cloak
                         class="sm:col-span-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                        <strong>Check eligibility:</strong> Pre-2000 PSPF/LASF exemptions normally apply only to members who joined before <strong>1 February 2000</strong>. Verify a formal NAPSA Exemption Order before saving.
                    </div>

                    @if($employee->exists)
                        @php $empDocs = $employee->documents()->latest()->get(['id', 'title', 'document_type']); @endphp
                        <div class="sm:col-span-3 flex flex-col sm:flex-row sm:items-end gap-3">
                            <div class="flex-1">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Proof Document (from Document Vault)</label>
                                <select name="napsa_exemption_document_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">None linked yet (raises a payroll warning)</option>
                                    @foreach($empDocs as $doc)
                                        <option value="{{ $doc->id }}" @selected((int) old('napsa_exemption_document_id', $employee->napsa_exemption_document_id) === $doc->id)>
                                            {{ $doc->title ?: ucfirst(str_replace('_', ' ', $doc->document_type)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <a href="{{ route('employees.documents.index', $employee) }}" class="text-xs font-semibold text-accent hover:underline whitespace-nowrap pb-2">
                                Upload proof in Document Vault →
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email (for Payslips & ESS)</label>
                <input name="email" type="email" value="{{ old('email', $employee->email) }}" data-zs-validate="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp Phone (e.g. 260977...)</label>
                <input name="whatsapp_phone" value="{{ old('whatsapp_phone', $employee->whatsapp_phone) }}" data-zs-validate="phone" placeholder="+260971234567" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        @if(!$employee->user_id)
            <label class="mt-4 flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="create_portal_account" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600">
                <span>
                    <span class="font-semibold text-slate-900">Create Employee Self-Service portal login</span>
                    <span class="block text-xs text-slate-500 mt-0.5">
                        @if(config('auth.verification.required'))
                            We will email the employee a temporary password and a verification link so they can set their own password on first sign-in.
                        @else
                            We will email the employee a temporary password so they can set their own password on first sign-in.
                        @endif
                    </span>
                </span>
            </label>
        @elseif($employee->user)
            <p class="mt-4 text-sm text-slate-600">
                <span class="font-medium text-slate-800">Portal login:</span> {{ $employee->user->email }} ·
                @if($employee->user->must_change_password)
                    <span class="text-amber-700">hasn't signed in and set a password yet</span>
                @else
                    <span class="text-emerald-700">password set</span>
                @endif
                @if(config('auth.verification.required'))
                    · {!! $employee->user->hasVerifiedEmail() ? '<span class="text-emerald-700">email confirmed</span>' : '<span class="text-amber-700">email not confirmed</span>' !!}
                @endif
                <span class="block text-xs text-slate-500 mt-1">Lost the email or forgot their password? Use “Resend login details” at the top of this page.</span>
            </p>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">2. Employment & Banking</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Job Title *</label>
                <input name="job_title" value="{{ old('job_title', $employee->job_title) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Department</label>
                @include('admin.employees._department-picker', ['value' => old('department', $employee->department)])
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Job Category (Minimum Wage Check) *</label>
                <select name="job_category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['domestic', 'general', 'shop', 'skilled', 'management'] as $cat)
                        <option value="{{ $cat }}" @selected(old('job_category', $employee->job_category) === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hire Date *</label>
                <input name="hire_date" type="date" value="{{ old('hire_date', $employee->hire_date?->toDateString() ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Annual Leave Balance (Days)</label>
                <input name="annual_leave_balance" type="number" step="0.5" value="{{ old('annual_leave_balance', $employee->annual_leave_balance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['active', 'inactive', 'terminated'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $employee->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            @if($schedules->isNotEmpty())
                <div x-data="{ rotating: @js($schedules->where('kind', 'rotating')->pluck('id')->map(fn ($id) => (string) $id)->values()), picked: @js((string) old('work_schedule_id', $employee->work_schedule_id)) }">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Work schedule</label>
                    <select name="work_schedule_id" x-model="picked" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{{ ($default = $schedules->firstWhere('is_default', true)) ? 'Company default ('.$default->name.')' : 'None (Monday to Friday)' }}</option>
                        @foreach($schedules as $schedule)
                            <option value="{{ $schedule->id }}">{{ $schedule->name }}</option>
                        @endforeach
                    </select>
                    <label x-show="rotating.includes(picked)" x-cloak class="mt-2 flex items-center gap-2 text-xs text-slate-600">Starts on day
                        <input type="number" name="schedule_start_day" min="1" max="{{ \App\Models\WorkSchedule::MAX_CYCLE }}" value="{{ old('schedule_start_day', ($employee->schedule_offset ?? 0) + 1) }}" class="w-16 rounded border border-slate-300 px-1.5 py-1"> of the rotation</label>
                </div>
            @endif
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reports to <span class="font-normal text-slate-400">(line manager)</span></label>
                <select name="reports_to_employee_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— No line manager —</option>
                    @foreach($managers as $manager)
                        <option value="{{ $manager->id }}" @selected((string) old('reports_to_employee_id', $employee->reports_to_employee_id) === (string) $manager->id)>
                            {{ $manager->full_name }}{{ $manager->job_title ? ' · '.$manager->job_title : '' }}{{ $manager->user_id ? '' : ' (no login)' }}
                        </option>
                    @endforeach
                </select>
                @error('reports_to_employee_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            @php $pendingBank = $employee->exists ? \App\Models\BankDetailChange::where('employee_id', $employee->id)->where('status', 'pending')->latest()->first() : null; @endphp
            @if($pendingBank)
                <div class="md:col-span-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    A payment details change is waiting for approval
                    ({{ collect($pendingBank->diff())->map(fn ($r) => $r['label'].': '.($r['to'] ?? '—'))->implode(', ') }}).
                    <a href="{{ route('bank-changes.index') }}" class="font-semibold underline">Review</a>
                </div>
            @endif
            @if($employee->exists)
                <p class="md:col-span-3 text-xs text-slate-500">Changes to payment details need another admin's approval before payroll uses them.</p>
            @endif
            @php
                $empBozBanks = \App\Models\Bank::query()
                    ->where('is_active', true)
                    ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                    ->orderBy('short_name')
                    ->get(['short_name', 'category']);
                $empCommBanks = $empBozBanks->where('category', 'commercial_bank')->pluck('short_name')->values();
                $empOtherBanks = $empBozBanks->where('category', '!=', 'commercial_bank')->pluck('short_name')->values();
                if ($empCommBanks->isEmpty()) {
                    $empCommBanks = collect(['AB Bank', 'ABSA', 'Access', 'BOC', 'Citibank', 'Ecobank', 'FAB', 'FCB', 'FNB', 'Indo-Zambia', 'Stanbic', 'Stanchart', 'UBA', 'Zanaco', 'ZICB']);
                }
                if ($empOtherBanks->isEmpty()) {
                    $empOtherBanks = collect(['Natsave', 'ZNBS']);
                }
            @endphp
            <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-4"
                 x-data="{ method: @js(old('payment_method', $employee->payment_method ?: 'bank')) }">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Method *</label>
                    <select name="payment_method" x-model="method" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach(['bank' => 'Bank Transfer', 'mobile_money' => 'Mobile Money', 'cash' => 'Cash'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('payment_method', $employee->payment_method) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Bank fields (hidden on Mobile Money & Cash) --}}
                <div x-show="method === 'bank'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank</label>
                    <select name="bank_name" :disabled="method !== 'bank'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Select bank…</option>
                        <optgroup label="Commercial Banks">
                            @foreach($empCommBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name', $employee->bank_name) === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Building Society &amp; Savings Bank">
                            @foreach($empOtherBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name', $employee->bank_name) === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div x-show="method === 'bank'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Branch <span class="font-normal text-slate-400">(searchable)</span></label>
                    <input name="bank_branch" :disabled="method !== 'bank'" value="{{ old('bank_branch', $employee->bank_branch) }}" placeholder="Search branch or type custom…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div x-show="method === 'bank'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_code" :disabled="method !== 'bank'" value="{{ old('bank_code', $employee->bank_code) }}" placeholder="e.g. 01" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono">
                </div>
                <div x-show="method === 'bank'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SWIFT / BIC Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_swift_code" :disabled="method !== 'bank'" value="{{ old('bank_swift_code', $employee->bank_swift_code) }}" placeholder="e.g. ZNCOZMLU" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono uppercase">
                </div>
                <div x-show="method === 'bank'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Branch Sort Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_sort_code" :disabled="method !== 'bank'" inputmode="numeric" value="{{ old('bank_sort_code', $employee->bank_sort_code) }}" placeholder="6 digits" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>

                {{-- Account / Mobile Number (placed BEFORE Mobile Money Provider so typing auto-selects provider) --}}
                <div x-show="method !== 'cash'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="method === 'mobile_money' ? 'Mobile Money Number' : 'Account Number'">Account Number</label>
                    <input name="bank_account_no" :disabled="method === 'cash'" value="{{ old('bank_account_no', $employee->bank_account_no) }}"
                           :placeholder="method === 'mobile_money' ? '097 / 077 / 057 / 096 / 095…' : 'Account number'"
                           @input="if (method === 'mobile_money') { const d = ($event.target.value || '').replace(/\D+/g, ''); const p = d.startsWith('260') ? d.slice(3, 5) : (d.startsWith('0') ? d.slice(1, 3) : d.slice(0, 2)); const prov = $el.closest('form').querySelector('[data-zs-momo-provider]'); if (prov) { if (['97','77','57'].includes(p)) prov.value = 'Airtel Money'; else if (['96','76','56'].includes(p)) prov.value = 'MTN MoMo'; else if (['95','75','55'].includes(p)) prov.value = 'Zamtel Kwacha'; } }"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('bank_account_no')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    <p x-show="method === 'mobile_money'" class="text-[11px] text-slate-400 mt-1">Airtel: 097/077/057 · MTN: 096/076/056 · Zamtel: 095/075/055.</p>
                </div>

                {{-- Mobile Money Provider (auto-populated from number, hidden on Bank & Cash) --}}
                <div x-show="method === 'mobile_money'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Money Provider <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <select name="bank_name" data-zs-momo-provider :disabled="method !== 'mobile_money'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Select provider…</option>
                        @foreach(\App\Support\PaymentDetails::PROVIDERS as $p)
                            <option value="{{ $p['label'] }}" @selected(old('bank_name', $employee->bank_name) === $p['label'])>{{ $p['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">3. Active Salary Contract & Voluntary Deductions</h2>

        @php
            $wageSchedules = (\App\Models\StatutoryRuleVersion::activeForDate(now()->toDateString()))?->wageSchedules() ?? \App\Support\StatutoryWageSchedule::defaults();
            $currentSuggestions = $employee->exists ? \App\Support\StatutoryWageSchedule::suggestedAllowances($employee, $contract) : [];
        @endphp
        <div class="mb-5 rounded-xl border border-slate-200 bg-sky-50/40 p-4"
             x-data="{
                 sector: @js(old('wage_sector', $employee->wage_sector ?? '')),
                 grade: @js(old('wage_grade', $employee->wage_grade ?? '')),
                 exempt: @js((bool) old('is_wage_exempt', $employee->is_wage_exempt ?? false)),
                 schedules: @js($wageSchedules),
                 get grades() {
                     return this.sector && this.schedules[this.sector] ? this.schedules[this.sector] : {};
                 },
                 get activeFloor() {
                     if (this.exempt || this.sector === 'exempt') return null;
                     const g = this.grades[this.grade];
                     return g ? g : null;
                 }
             }">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-navy-900">Statutory Minimum Wage Order (ECA No. 3 of 2019)</h3>
                    <p class="text-[11px] text-slate-500">Sets the sector floor, hours divisor (195 hrs Shop / 208 hrs other), and allowance guidance. Leave blank to use legacy Job Category.</p>
                </div>
                <template x-if="activeFloor">
                    <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-[11px] font-semibold text-navy-900">
                        Floor: K <span x-text="Number(activeFloor.monthly).toLocaleString('en-ZM', {minimumFractionDigits: 2})"></span>/mo
                        <template x-if="activeFloor.hourly">
                            <span> · K <span x-text="Number(activeFloor.hourly).toFixed(2)"></span>/hr</span>
                        </template>
                    </span>
                </template>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Statutory Sector / Order</label>
                    <select name="wage_sector" x-model="sector" @change="grade = Object.keys(grades)[0] || ''" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                        <option value="">Use Job Category default</option>
                        @foreach(\App\Support\StatutoryWageSchedule::SECTORS as $sKey => $sLabel)
                            <option value="{{ $sKey }}">{{ $sLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Grade / Classification</label>
                    <select name="wage_grade" x-model="grade" :disabled="!sector || sector === 'exempt'" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs disabled:bg-slate-100">
                        <option value="">— Select grade —</option>
                        <template x-for="(info, code) in grades" :key="code">
                            <option :value="code" x-text="info.label + ' (K' + Number(info.monthly).toFixed(2) + ')'"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pay Basis</label>
                    <select name="pay_basis" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                        @foreach(\App\Support\StatutoryWageSchedule::PAY_BASES as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected(old('pay_basis', $employee->pay_basis ?? 'monthly') === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col justify-center gap-1.5 pt-2">
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="is_wage_exempt" value="1" x-model="exempt" @checked(old('is_wage_exempt', $employee->is_wage_exempt ?? false)) class="rounded border-slate-300">
                        <span>Exempt (Degree/Diploma/Mgmt)</span>
                    </label>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3 pt-3 border-t border-slate-200/70 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Date of Birth <span class="font-normal text-slate-400">(NAPSA/NHIMA CSV)</span></label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee->date_of_birth?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Branch / Cost Centre / Project</label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <input name="branch" value="{{ old('branch', $employee->branch) }}" placeholder="Branch" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                        <input name="cost_centre" value="{{ old('cost_centre', $employee->cost_centre) }}" placeholder="Cost Ctr" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                        <input name="project" value="{{ old('project', $employee->project) }}" placeholder="Project" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Probation End &amp; Notice Days</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="date" name="probation_end_date" value="{{ old('probation_end_date', $employee->probation_end_date?->toDateString()) }}" title="Probation end date" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                        <input type="number" name="notice_period_days" min="0" max="180" value="{{ old('notice_period_days', $employee->notice_period_days ?? 30) }}" placeholder="Notice days" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Piece-Rate Unit Label <span class="font-normal text-slate-400">(if Piece Rate)</span></label>
                    <input name="piece_unit_label" value="{{ old('piece_unit_label', $contract->piece_unit_label) }}" placeholder="e.g. crate, bag, brick, km" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Default Rate per Unit (ZMW) <span class="font-normal text-slate-400">(if Piece Rate)</span></label>
                    <input type="number" step="0.01" min="0" name="piece_default_rate" value="{{ old('piece_default_rate', $contract->piece_default_rate) }}" placeholder="e.g. 25.00" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-2 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Next of Kin Name</label>
                    <input name="next_of_kin_name" value="{{ old('next_of_kin_name', $employee->next_of_kin_name) }}" placeholder="Full name" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Next of Kin Phone</label>
                    <input name="next_of_kin_phone" value="{{ old('next_of_kin_phone', $employee->next_of_kin_phone) }}" placeholder="e.g. 097XXXXXXX" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Relationship</label>
                    <input name="next_of_kin_relationship" value="{{ old('next_of_kin_relationship', $employee->next_of_kin_relationship) }}" placeholder="Spouse, Parent, Sibling…" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div class="md:col-span-4 flex flex-wrap gap-5 pt-2 text-[11px] text-slate-700">
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="is_security_guard" value="1" @checked(old('is_security_guard', $employee->is_security_guard ?? false)) class="rounded border-slate-300">
                        <span>Security Guard (Cat II · +15% night shift 18:00–06:00)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="uses_own_tools" value="1" @checked(old('uses_own_tools', $employee->uses_own_tools ?? false)) class="rounded border-slate-300">
                        <span>Uses own tools (suggest K150/mo tool allowance)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="uses_own_machine" value="1" @checked(old('uses_own_machine', $employee->uses_own_machine ?? false)) class="rounded border-slate-300">
                        <span>Uses own sewing machine (suggest K150/mo machine allowance)</span>
                    </label>
                </div>
            </div>
            @if(! empty($currentSuggestions))
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                    <strong>Conditional statutory allowance check (suggestion only):</strong>
                    Verify whether these are provided in kind; otherwise consider adding:
                    @foreach($currentSuggestions as $sg)
                        <span class="font-semibold">{{ $sg['name'] }} ({{ $sg['amount_label'] }})</span>@if(! $loop->last), @endif
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4" x-data="{ contractType: @js(old('contract_type', $contract->contract_type ?? 'permanent')), internSubtype: @js(old('internship_subtype', $contract->internship_subtype ?? 'academic_attachment')) }">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Type *</label>
                <select name="contract_type" x-model="contractType" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(\App\Models\EmployeeContract::CONTRACT_TYPES as $k => $v)
                        <option value="{{ $k }}" @selected(old('contract_type', $contract->contract_type) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="contractType === 'internship'" x-cloak class="md:col-span-3 rounded-xl border border-sky-200 bg-sky-50/70 p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-sky-900">Internship / Attachment Details</h4>
                    <span class="text-[11px] font-medium text-sky-800">Upload &amp; link the University / College attachment letter before exempting NAPSA or minimum wage.</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Internship Subtype</label>
                        <select name="internship_subtype" x-model="internSubtype" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach(\App\Models\EmployeeContract::INTERNSHIP_SUBTYPES as $ik => $iv)
                                <option value="{{ $ik }}" @selected(old('internship_subtype', $contract->internship_subtype ?? 'academic_attachment') === $ik)>{{ $iv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Institution Name</label>
                        <input name="institution_name" value="{{ old('institution_name', $contract->institution_name) }}" placeholder="e.g. UNZA, CBU, Evelyn Hone" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Attachment Letter Document</label>
                        <select name="attachment_letter_document_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">None linked yet</option>
                            @foreach(($employee->exists ? $employee->documents : collect()) as $doc)
                                <option value="{{ $doc->id }}" @selected((int) old('attachment_letter_document_id', $contract->attachment_letter_document_id) === $doc->id)>{{ $doc->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @error('attachment_letter_document_id')<p class="text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="stipend_mode" value="1" @checked(old('stipend_mode', $contract->stipend_mode ?? false)) class="rounded border-slate-300">
                    <span>Display pay as <strong>Monthly Stipend</strong> instead of Basic Salary on payslips</span>
                </label>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="contractType === 'internship' ? 'Monthly Stipend / Pay *' : 'Basic Salary *'">Basic Salary *</label>
                <div class="flex gap-2">
                    <select name="currency" aria-label="Contract currency" class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        @foreach(\App\Models\EmployeeContract::CURRENCIES as $code => $label)<option value="{{ $code }}" @selected(old('currency', $contract->currency ?? 'ZMW') === $code)>{{ $code }}</option>@endforeach
                    </select>
                    <input name="basic_salary" type="number" step="0.01" value="{{ old('basic_salary', $contract->basic_salary) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <p class="text-[11px] text-slate-400 mt-1">USD contracts: allowances are in USD too. Pay, tax and NAPSA are worked out in kwacha at each run's exchange rate.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Gratuity % (Fixed-Term only)</label>
                <input name="gratuity_percent" type="number" step="1" value="{{ old('gratuity_percent', ($contract->gratuity_rate ?? 0) * 100) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Leave Accrual Override <span class="font-normal text-slate-400">(days/mo, 0 for interns)</span></label>
                <input name="leave_accrual_rate" type="number" step="0.25" min="0" max="10" value="{{ old('leave_accrual_rate', $contract->leave_accrual_rate) }}" placeholder="Org default" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Leave Daily Divisor <span class="font-normal text-slate-400">(optional)</span></label>
                <select name="leave_daily_divisor" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Use org default</option>
                    @foreach([22 => '22 working days', 24 => '24 days', 26 => '26 days', 30 => '30 calendar days'] as $div => $label)
                        <option value="{{ $div }}" @selected((string) old('leave_daily_divisor', $contract->leave_daily_divisor) === (string) $div)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Housing Allowance (ZMW)</label>
                <input name="housing_allowance" type="number" step="0.01" value="{{ old('housing_allowance', $contract->housing_allowance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Transport Allowance (ZMW)</label>
                <input name="transport_allowance" type="number" step="0.01" value="{{ old('transport_allowance', $contract->transport_allowance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contract End Date (Fixed-Term)</label>
                <input name="contract_end_date" type="date" value="{{ old('contract_end_date', $contract->end_date?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        {{-- Dynamic Recurring Earnings & Deductions --}}
        <div class="mt-6 pt-5 border-t border-slate-200 grid grid-cols-1 lg:grid-cols-2 gap-6"
            x-data="contractComponents({
                earnings: @js($initialEarnings),
                deductions: @js($initialDeductions),
                catalog: @js($catalogJs)
            })">

            {{-- Recurring Custom Earnings --}}
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700">Recurring Additional Earnings</h3>
                        <p class="text-[11px] text-slate-500">Auto-included in every monthly payroll run.</p>
                    </div>
                    <select x-model="pickEarning" @change="addEarning()" class="rounded-lg border border-teal-300 bg-teal-50 text-teal-800 text-xs font-semibold px-2 py-1">
                        <option value="">+ Add Earning...</option>
                        <template x-for="c in catalog.filter(x => x.category === 'earning' && !['HOUSING','TRANSPORT'].includes(x.code))" :key="c.id">
                            <option :value="c.id" x-text="c.name"></option>
                        </template>
                        <option value="__custom__">+ Custom Earning</option>
                    </select>
                </div>

                <div class="space-y-2">
                    <template x-if="earnings.length === 0">
                        <div class="rounded-lg border border-dashed border-slate-300 p-3 text-center text-xs text-slate-400">No extra recurring earnings.</div>
                    </template>
                    <template x-for="(e, idx) in earnings" :key="idx">
                        <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/50 space-y-2">
                            <input type="hidden" :name="`recurring_earnings[${idx}][pay_component_id]`" :value="e.pay_component_id || ''">
                            <input type="hidden" :name="`recurring_earnings[${idx}][code]`" :value="e.code || ''">
                            <div class="flex items-center gap-2">
                                <input type="text" :name="`recurring_earnings[${idx}][name]`" x-model="e.name" required placeholder="Allowance name" class="flex-1 rounded border border-slate-300 bg-white px-2 py-1 text-xs font-semibold">
                                <button type="button" @click="earnings.splice(idx, 1)" class="text-slate-400 hover:text-rose-600 text-xs px-1">✕</button>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <select :name="`recurring_earnings[${idx}][calculation_type]`" x-model="e.calculation_type" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                    <option value="fixed">Fixed (ZMW)</option>
                                    <option value="percentage_basic">% of Basic</option>
                                    <option value="rate_x_qty">Rate × Qty</option>
                                </select>
                                <input type="number" step="0.01" min="0" :name="`recurring_earnings[${idx}][rate]`" x-model.number="e.rate" placeholder="Amount / %" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs tabular-nums">
                            </div>
                            <div class="flex items-center gap-4 text-[11px] text-slate-600">
                                <label class="inline-flex items-center gap-1">
                                    <input type="hidden" :name="`recurring_earnings[${idx}][is_taxable]`" value="0">
                                    <input type="checkbox" :name="`recurring_earnings[${idx}][is_taxable]`" value="1" x-model="e.is_taxable" class="rounded border-slate-300 text-teal-600">
                                    <span>Taxable</span>
                                </label>
                                <label class="inline-flex items-center gap-1">
                                    <input type="hidden" :name="`recurring_earnings[${idx}][is_pro_rata]`" value="0">
                                    <input type="checkbox" :name="`recurring_earnings[${idx}][is_pro_rata]`" value="1" x-model="e.is_pro_rata" class="rounded border-slate-300 text-teal-600">
                                    <span>Pro-rata</span>
                                </label>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Recurring Voluntary Deductions --}}
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700">Recurring Voluntary Deductions</h3>
                        <p class="text-[11px] text-slate-500">Requires written consent (Employment Code Act s.68).</p>
                    </div>
                    <select x-model="pickDeduction" @change="addDeduction()" class="rounded-lg border border-rose-300 bg-rose-50 text-rose-800 text-xs font-semibold px-2 py-1">
                        <option value="">+ Add Deduction...</option>
                        <template x-for="c in catalog.filter(x => x.category === 'deduction')" :key="c.id">
                            <option :value="c.id" x-text="c.name"></option>
                        </template>
                        <option value="__custom__">+ Custom Deduction</option>
                    </select>
                </div>

                <div class="space-y-2">
                    <template x-if="deductions.length === 0">
                        <div class="rounded-lg border border-dashed border-slate-300 p-3 text-center text-xs text-slate-400">No recurring voluntary deductions.</div>
                    </template>
                    <template x-for="(d, idx) in deductions" :key="idx">
                        <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/50 space-y-2">
                            <input type="hidden" :name="`recurring_deductions[${idx}][pay_component_id]`" :value="d.pay_component_id || ''">
                            <input type="hidden" :name="`recurring_deductions[${idx}][code]`" :value="d.code || ''">
                            <div class="flex items-center gap-2">
                                <input type="text" :name="`recurring_deductions[${idx}][name]`" x-model="d.name" required placeholder="Deduction name" class="flex-1 rounded border border-slate-300 bg-white px-2 py-1 text-xs font-semibold">
                                <button type="button" @click="deductions.splice(idx, 1)" class="text-slate-400 hover:text-rose-600 text-xs px-1">✕</button>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <select :name="`recurring_deductions[${idx}][calculation_type]`" x-model="d.calculation_type" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                    <option value="fixed">Fixed (ZMW)</option>
                                    <option value="percentage_basic">% of Basic</option>
                                    <option value="percentage_gross">% of Gross</option>
                                </select>
                                <input type="number" step="0.01" min="0" :name="`recurring_deductions[${idx}][rate]`" x-model.number="d.rate" placeholder="Amount / %" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs tabular-nums">
                            </div>
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                                <input type="hidden" :name="`recurring_deductions[${idx}][consent_signed]`" value="0">
                                <input type="checkbox" :name="`recurring_deductions[${idx}][consent_signed]`" value="1" x-model="d.consent_signed" class="rounded border-slate-300 text-teal-600">
                                <span>Written employee consent on file (ECA s.68)</span>
                            </label>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @php $employerCustomFields = \App\Support\EmployeeFieldSetup::customFields(); @endphp
    @if(! empty($employerCustomFields))
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-bold text-slate-900">Additional Organization Fields</h2>
                <a href="{{ route('settings.onboarding.index', ['tab' => 'fields']) }}" class="text-xs font-semibold text-accent hover:underline">Manage fields →</a>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($employerCustomFields as $cf)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $cf['label'] }}{{ $cf['required'] ? ' *' : '' }}</label>
                        <input name="custom_fields[{{ $cf['key'] }}]"
                               value="{{ old('custom_fields.'.$cf['key'], $employee->custom_fields[$cf['key']] ?? '') }}"
                               @if($cf['required']) required @endif
                               placeholder="{{ $cf['example'] ?? '' }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex justify-center sm:justify-end gap-3">
        <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700">Cancel</a>
        <button type="submit" class="px-6 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save Employee</button>
    </div>
</form>

<script>
function contractComponents(cfg) {
    return {
        earnings: cfg.earnings || [],
        deductions: cfg.deductions || [],
        catalog: cfg.catalog || [],
        pickEarning: '',
        pickDeduction: '',
        addEarning() {
            if (!this.pickEarning) return;
            if (this.pickEarning === '__custom__') {
                this.earnings.push({ pay_component_id: null, code: null, name: '', calculation_type: 'fixed', rate: 0, quantity: 1, is_taxable: true, is_pro_rata: false });
            } else {
                const c = this.catalog.find(x => String(x.id) === String(this.pickEarning));
                if (c) this.earnings.push({ pay_component_id: c.id, code: c.code, name: c.name, calculation_type: c.calculation_type, rate: c.default_value, quantity: 1, is_taxable: c.is_taxable, is_pro_rata: c.is_pro_rata });
            }
            this.pickEarning = '';
        },
        addDeduction() {
            if (!this.pickDeduction) return;
            if (this.pickDeduction === '__custom__') {
                this.deductions.push({ pay_component_id: null, code: null, name: '', calculation_type: 'fixed', rate: 0, quantity: 1, consent_signed: true });
            } else {
                const c = this.catalog.find(x => String(x.id) === String(this.pickDeduction));
                if (c) this.deductions.push({ pay_component_id: c.id, code: c.code, name: c.name, calculation_type: c.calculation_type, rate: c.default_value, quantity: 1, consent_signed: true });
            }
            this.pickDeduction = '';
        },
    };
}
</script>
@endsection
