@extends('layouts.app')

@section('title', 'Company Profile — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Company Profile</h1>
        <p class="text-sm text-slate-500">Tax registrations, pay day, payroll controls, and minimum wage enforcement.</p>
    </div>
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <a href="{{ route('settings.statutory') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Statutory Rules &amp; Wages →</a>
        @can('manage-settings')
            <a href="{{ route('settings.branding.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Branding →</a>
        @endcan
        @can('manage-team')
            <a href="{{ route('settings.team.index') }}" class="px-3 py-1.5 rounded-lg bg-navy-900 text-white hover:bg-navy-700">Team &amp; Access →</a>
        @endcan
    </div>
</div>

<div class="max-w-3xl">
    @can('manage-settings')
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <form method="POST" action="{{ route('settings.company.update') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Company Name</label>
                <input name="name" value="{{ old('name', $company->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA TPIN</label>
                    <input name="tpin" value="{{ old('tpin', $company->tpin) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Employer No</label>
                    <input name="napsa_employer_no" value="{{ old('napsa_employer_no', $company->napsa_employer_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Employer No</label>
                    <input name="nhima_employer_no" value="{{ old('nhima_employer_no', $company->nhima_employer_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Day (1–31)</label>
                    <input name="pay_day" type="number" min="1" max="31" value="{{ old('pay_day', $company->pay_day) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WCFCB Rate (e.g. 0.015)</label>
                    <input name="wcfcb_rate" type="number" step="0.0001" value="{{ old('wcfcb_rate', $company->wcfcb_rate) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="sdl_applicable" value="1" @checked($company->sdl_applicable)>
                        <span>Apply 0.5% SDL (Employer)</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Staff number prefix</label>
                    <input name="staff_no_prefix" value="{{ old('staff_no_prefix', $company->staff_no_prefix) }}" placeholder="e.g. EMP-" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Start numbering from</label>
                    <input name="staff_no_next" type="number" min="1" value="{{ old('staff_no_next', $company->staff_no_next) }}" placeholder="Next: {{ \App\Models\Employee::nextStaffNo() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <label class="inline-flex items-start gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="require_dual_approval" value="1" class="mt-0.5" @checked($company->require_dual_approval)>
                        <span>Dual approval (maker-checker)
                            <span class="block font-normal text-slate-500">When you have more than one admin, the person who prepared or last changed a payroll cannot approve it. Used until you set up your own <a href="{{ route('settings.approvals.index') }}" class="font-semibold text-[#05214f] underline">approval chains</a>.</span>
                        </span>
                    </label>
                </div>
                <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Minimum Wage Check Enforcement</p>
                        <p class="text-[11px] text-slate-500">Choose whether contracts below the statutory / CBA floor block payroll approval or only show a warning.</p>
                    </div>
                    <select name="enforce_minimum_wage_as" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                        <option value="blocker" @selected(($company->enforce_minimum_wage_as ?? 'blocker') === 'blocker')>Hard Blocker (Prevent Approval)</option>
                        <option value="warning" @selected(($company->enforce_minimum_wage_as ?? 'blocker') === 'warning')>Warning Only (Allow Approval)</option>
                    </select>
                </div>
                <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 flex flex-col sm:flex-row sm:items-start gap-3">
                    <label class="inline-flex items-start gap-2 text-xs font-semibold text-slate-700 flex-1">
                        <input type="checkbox" name="attendance_enabled" value="1" class="mt-0.5" @checked($company->attendance_enabled)>
                        <span>Attendance &amp; shifts (optional)
                            <span class="block font-normal text-slate-500">Staff clock in and out from the portal with their phone's location, you publish rotas, and overtime flows into payroll.</span>
                        </span>
                    </label>
                    <label class="text-xs font-semibold text-slate-700">Normal hours a day
                        <input name="attendance_daily_hours" type="number" step="0.5" min="1" max="16" value="{{ old('attendance_daily_hours', $company->attendance_daily_hours) }}" class="mt-1 w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                <input name="address" value="{{ old('address', $company->address) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Town</label>
                    <select name="town" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Select —</option>
                        @foreach(\App\Support\ZambiaPlaces::towns() as $town)
                            <option value="{{ $town }}" @selected(old('town', $company->town) === $town)>{{ $town }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                    <input name="phone" value="{{ old('phone', $company->phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                    <input name="email" type="email" value="{{ old('email', $company->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                @php
                    $coBozBanks = \App\Models\Bank::query()
                        ->where('is_active', true)
                        ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                        ->orderBy('short_name')
                        ->get(['short_name', 'category']);
                    $coCommBanks = $coBozBanks->where('category', 'commercial_bank')->pluck('short_name')->values();
                    $coOtherBanks = $coBozBanks->where('category', '!=', 'commercial_bank')->pluck('short_name')->values();
                    if ($coCommBanks->isEmpty()) {
                        $coCommBanks = collect(['AB Bank', 'ABSA', 'Access', 'BOC', 'Citibank', 'Ecobank', 'FAB', 'FCB', 'FNB', 'Indo-Zambia', 'Stanbic', 'Stanchart', 'UBA', 'Zanaco', 'ZICB']);
                    }
                    if ($coOtherBanks->isEmpty()) {
                        $coOtherBanks = collect(['Natsave', 'ZNBS']);
                    }
                @endphp
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank</label>
                    <select name="bank_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Select bank…</option>
                        <optgroup label="Commercial Banks">
                            @foreach($coCommBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name', $company->bank_name) === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Building Society &amp; Savings Bank">
                            @foreach($coOtherBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name', $company->bank_name) === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Branch <span class="font-normal text-slate-400">(searchable)</span></label>
                    <input name="bank_branch" value="{{ old('bank_branch', $company->bank_branch) }}" placeholder="Search branch or type custom…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_code" value="{{ old('bank_code', $company->bank_code) }}" placeholder="e.g. 01" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SWIFT / BIC Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_swift_code" value="{{ old('bank_swift_code', $company->bank_swift_code) }}" placeholder="e.g. ZNCOZMLU" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Branch Sort Code <span class="font-normal text-slate-400">(auto-filled)</span></label>
                    <input name="bank_sort_code" inputmode="numeric" value="{{ old('bank_sort_code', $company->bank_sort_code) }}" placeholder="6 digits" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Account No</label>
                    <input name="bank_account_no" value="{{ old('bank_account_no', $company->bank_account_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold">Save Company Profile</button>
            </div>
        </form>
    </div>
    @else
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div><dt class="text-xs text-slate-500">Company</dt><dd class="font-semibold">{{ $company->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">TPIN</dt><dd class="font-semibold">{{ $company->tpin ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">NAPSA employer no.</dt><dd class="font-semibold">{{ $company->napsa_employer_no ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">NHIMA employer no.</dt><dd class="font-semibold">{{ $company->nhima_employer_no ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Pay day</dt><dd class="font-semibold">{{ $company->pay_day }}</dd></div>
            <div><dt class="text-xs text-slate-500">Dual approval</dt><dd class="font-semibold">{{ $company->require_dual_approval ? 'On' : 'Off' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Minimum wage check</dt><dd class="font-semibold capitalize">{{ $company->enforce_minimum_wage_as ?? 'blocker' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Approvals</dt><dd class="font-semibold"><a href="{{ route('settings.approvals.index') }}" class="text-[#05214f] underline">See how requests are approved</a></dd></div>
        </dl>
        <p class="mt-4 text-xs text-slate-500">Company details are managed by your admins.</p>
    </div>
    @endcan
</div>
@endsection
