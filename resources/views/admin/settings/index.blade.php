@extends('layouts.app')
@section('title', 'Statutory & Company Settings — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Company & Zambia Statutory Rules</h1>
        <p class="text-sm text-slate-500">All tax bands, NAPSA ceilings, NHIMA rates, and minimum wages are data-driven so budget updates never require code changes.</p>
    </div>
    <div class="flex flex-wrap gap-2 justify-center sm:justify-end self-center sm:self-auto">
        <a href="{{ route('settings.working-hours.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">Working hours →</a>
        @can('manage-settings')
            <a href="{{ route('settings.leave-types.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold">Leave types →</a>
        @endcan
        @can('manage-team')
            <a href="{{ route('settings.team.index') }}" class="px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Team &amp; access →</a>
        @endcan
    </div>
</div>

@can('manage-settings')
{{-- Email delivery --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm mb-6">
    <div class="h-1 bg-gradient-to-r from-navy-900 via-navy-700 to-accent"></div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_340px]">
        {{-- Left: Status & Configuration Details --}}
        <div class="p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 shrink-0 mt-0.5">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-base font-bold text-slate-900">Email Delivery</h2>
                            @if($mailStatus['is_configured'])
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold px-2.5 py-0.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Configured
                                </span>
                            @elseif($mailStatus['mailer'] === 'log')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-semibold px-2.5 py-0.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Log only — emails are not sent
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold px-2.5 py-0.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    Incomplete
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Used for payslips, portal logins, and document requests. Credentials are managed in the server's <code class="text-[11px] bg-slate-100 px-1.5 py-0.5 rounded font-mono text-slate-700">.env</code> file.</p>
                    </div>
                </div>
            </div>

            {{-- Config Mini-Cards --}}
            <dl class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 text-sm">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Provider</dt>
                    <dd class="mt-1 font-semibold text-navy-900">{{ $mailStatus['is_gmail'] ? 'Gmail (SMTP)' : strtoupper($mailStatus['mailer']) }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Server</dt>
                    <dd class="mt-1 font-semibold text-navy-900 font-mono text-xs tabular-nums">{{ $mailStatus['host'] ? $mailStatus['host'].':'.$mailStatus['port'] : '—' }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Account</dt>
                    <dd class="mt-1 font-semibold text-navy-900 text-xs break-all">{{ $mailStatus['username'] ?: '—' }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Sends as</dt>
                    <dd class="mt-1 font-semibold text-navy-900 text-xs leading-snug">
                        {{ $mailStatus['from_name'] }}
                        <span class="block font-normal text-slate-500 break-all">{{ $mailStatus['from_address'] ?: 'not set' }}</span>
                    </dd>
                </div>
            </dl>

            {{-- Email Verification Callout --}}
            <div class="rounded-lg border border-sky-100 border-l-4 border-l-accent bg-sky-50/60 px-4 py-3 text-xs text-slate-700 leading-relaxed">
                <span class="font-bold text-navy-900">Email verification:</span>
                @if($mailStatus['verification_required'])
                    <span class="font-semibold text-emerald-700">On</span> — employer sign-ups, employee portal logins you create, and changed email addresses must be confirmed with a link valid for <strong>{{ \App\Mail\VerifyEmailMail::expiryLabel($mailStatus['verification_expire']) }}</strong>.
                @else
                    <span class="font-semibold text-amber-700">Off</span> (<code class="text-[11px] bg-white px-1 rounded">AUTH_EMAIL_VERIFICATION=false</code>).
                @endif
            </div>

            @if($mailStatus['mailer'] === 'smtp' && ! $mailStatus['is_configured'])
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                    Set <code class="bg-white px-1 rounded font-mono">MAIL_USERNAME</code> (your Gmail address) and <code class="bg-white px-1 rounded font-mono">MAIL_PASSWORD</code> (a Gmail App Password) in <code class="bg-white px-1 rounded font-mono">.env</code>, then run <code class="bg-white px-1 rounded font-mono">php artisan config:clear</code>.
                </div>
            @endif
            @if($mailStatus['is_gmail'])
                <p class="text-[11px] text-slate-500">
                    <strong>Gmail sending limits:</strong> ~500 emails/day on personal accounts, 2,000/day on Google Workspace. Replies from employees route to the company email in your Company Profile.
                </p>
            @endif
        </div>

        {{-- Right: Test Email & Template Previews --}}
        <div class="bg-slate-50/80 border-t lg:border-t-0 lg:border-l border-slate-200 p-6 flex flex-col justify-between gap-5">
            <form method="POST" action="{{ route('settings.mail.test') }}" class="space-y-2.5">
                @csrf
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Send a test email to</label>
                <input type="email" name="test_email" required value="{{ old('test_email', auth()->user()->email) }}"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-accent focus:outline-none">
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold transition">
                    Send test email
                </button>
            </form>

            <div class="pt-4 border-t border-slate-200/80">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2.5">Preview templates</p>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach(\App\Http\Controllers\EmailPreviewController::TEMPLATES as $key => $label)
                        <a href="{{ route('settings.mail.preview', $key) }}" target="_blank"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-accent hover:text-navy-900 font-medium transition">
                            {{ $label }} <span class="text-slate-400 text-[10px]">↗</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endcan

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @can('manage-settings')
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Company Profile</h2>
        <form method="POST" action="{{ route('settings.company.update') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Company Name</label>
                <input name="name" value="{{ old('name', $company->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Day (1-31)</label>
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
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <label class="inline-flex items-start gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="require_dual_approval" value="1" class="mt-0.5" @checked($company->require_dual_approval)>
                        <span>Dual approval (maker-checker)
                            <span class="block font-normal text-slate-500">When you have more than one admin, the person who prepared or last changed a payroll cannot approve it. Used until you set up your own <a href="{{ route('settings.approvals.index') }}" class="font-semibold text-[#05214f] underline">approval chains</a>.</span>
                        </span>
                    </label>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Minimum Wage Check Enforcement</p>
                        <p class="text-[11px] text-slate-500">Choose whether contracts below the statutory / CBA floor block payroll approval or only show a warning.</p>
                    </div>
                    <select name="enforce_minimum_wage_as" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                        <option value="blocker" @selected(($company->enforce_minimum_wage_as ?? 'blocker') === 'blocker')>Hard Blocker (Prevent Approval)</option>
                        <option value="warning" @selected(($company->enforce_minimum_wage_as ?? 'blocker') === 'warning')>Warning Only (Allow Approval)</option>
                    </select>
                </div>
                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 flex flex-col sm:flex-row sm:items-start gap-3">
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
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Town / district</label>
                @include('partials.town-select', ['name' => 'town', 'value' => old('town', $company->town)])
                <p class="mt-1 text-xs text-slate-500">All 116 districts across Zambia's 10 provinces.</p>
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save Company Profile</button>
        </form>
    </div>
    @else
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-2">Company Profile</h2>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-xs text-slate-500">Company</dt><dd class="font-semibold">{{ $company->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">TPIN</dt><dd class="font-semibold">{{ $company->tpin ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">NAPSA employer no.</dt><dd class="font-semibold">{{ $company->napsa_employer_no ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">NHIMA employer no.</dt><dd class="font-semibold">{{ $company->nhima_employer_no ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Pay day</dt><dd class="font-semibold">{{ $company->pay_day }}</dd></div>
            <div><dt class="text-xs text-slate-500">Dual approval</dt><dd class="font-semibold">{{ $company->require_dual_approval ? 'On' : 'Off' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Approvals</dt><dd class="font-semibold"><a href="{{ route('settings.approvals.index') }}" class="text-[#05214f] underline">See how requests are approved</a></dd></div>
        </dl>
        <p class="mt-4 text-xs text-slate-500">Company details are managed by your admins.</p>
    </div>
    @endcan

    @if($activeRule)
        @include('statutory._summary', ['rule' => $activeRule])
    @endif
</div>


{{-- Pay Components Catalog --}}
<div class="mt-6 bg-white rounded-xl border border-slate-200 p-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Pay Components Catalog (Earnings & Deductions)</h2>
            <p class="text-xs text-slate-500">These items power the dynamic "+ Add Earning" and "+ Add Deduction" selectors in the Payroll Adjustment Drawer.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.components.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
        @csrf
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Component Name *</label>
            <input name="name" required placeholder="e.g. Responsibility Allowance" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Category *</label>
            <select name="category" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                <option value="earning">Earning</option>
                <option value="deduction">Deduction</option>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block font-semibold text-slate-700 mb-1">Calculation Mode *</label>
            <select name="calculation_type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                <option value="fixed">Fixed Amount (ZMW)</option>
                <option value="percentage_basic">% of Basic Salary</option>
                <option value="percentage_gross">% of Gross Pay</option>
                <option value="rate_x_qty">Rate × Quantity</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-700 mb-1">Default Value</label>
            <input name="default_value" type="number" step="0.01" min="0" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">+ Add Component</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_taxable" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Taxable (ZRA PAYE — for earnings)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_pro_rata" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Pro-rata on unpaid leave</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="requires_consent" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Requires ECA s.68 consent (for deductions)</span>
            </label>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Code</th>
                    <th class="px-3 py-2">Name</th>
                    <th class="px-3 py-2">Category</th>
                    <th class="px-3 py-2">Basis</th>
                    <th class="px-3 py-2 text-right">Default</th>
                    <th class="px-3 py-2">Flags</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($payComponents as $comp)
                    <tr class="{{ $comp->is_active ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2 font-mono text-[11px] text-slate-600">{{ $comp->code }}</td>
                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $comp->name }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $comp->category === 'earning' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $comp->category }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-slate-600">{{ str_replace('_', ' ', ucfirst($comp->calculation_type)) }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ str_starts_with($comp->calculation_type, 'percentage_') ? number_format($comp->default_value, 1).'%' : 'K '.number_format($comp->default_value, 2) }}
                        </td>
                        <td class="px-3 py-2 space-x-1">
                            @if($comp->category === 'earning')
                                <span class="px-1.5 py-0.5 rounded text-[10px] {{ $comp->is_taxable ? 'bg-slate-100 text-slate-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $comp->is_taxable ? 'Taxable' : 'Non-Taxable' }}
                                </span>
                                @if($comp->is_pro_rata)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-50 text-amber-700">Pro-rata</span>
                                @endif
                            @else
                                @if($comp->requires_consent)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-50 text-amber-700">ECA s.68</span>
                                @endif
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.components.toggle', $comp) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $comp->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $comp->is_active ? 'Active' : 'Archived' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Employee Document Requirements Catalog --}}
<div id="document-requirements" class="mt-6 bg-white rounded-xl border border-slate-200 p-6">
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-900">Employee Document Requirements (Upload Prompts)</h2>
            <p class="text-xs text-slate-500">Documents marked <strong>Required</strong> are automatically prompted in-app when employees log in.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <a href="{{ route('settings.onboarding.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Excel Template Setup →</a>
            <a href="{{ route('settings.benefits.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Health &amp; Pension Schemes →</a>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.document-requirements.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
        @csrf
        <div class="md:col-span-4">
            <label class="block font-semibold text-slate-700 mb-1">Document Name *</label>
            <input name="name" required placeholder="e.g. Police Clearance Certificate" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-6">
            <label class="block font-semibold text-slate-700 mb-1">Instructions for Employee</label>
            <input name="description" placeholder="e.g. Upload a clear scanned PDF issued within the last 6 months." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">+ Add Template</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_required" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Required for onboarding (auto-assigned to new employees)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="has_expiry" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Tracks expiry date (e.g. Work Permit, Licence)</span>
            </label>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Document</th>
                    <th class="px-3 py-2">Instructions</th>
                    <th class="px-3 py-2">Requirement (Click to Toggle)</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($documentRequirements as $req)
                    <tr x-data="docRequirement(@js(['is_required' => (bool) $req->is_required, 'has_expiry' => (bool) $req->has_expiry, 'is_active' => (bool) $req->is_active]))"
                        class="{{ $req->is_active ? '' : 'opacity-50' }}" :class="{ 'opacity-50': ! s.is_active }">
                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $req->name }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $req->description ?: '—' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap space-x-1">
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline" @submit.prevent="send($el, 'toggle_required')">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_required" value="1" :disabled="busy"
                                        title="Click to switch between Required and Optional"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold transition border disabled:opacity-60 {{ $req->is_required ? 'bg-teal-50 text-teal-700 hover:bg-teal-100 border-teal-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 border-slate-200' }}"
                                        :class="{ 'bg-teal-50 text-teal-700 hover:bg-teal-100 border-teal-200': s.is_required, 'bg-slate-100 text-slate-600 hover:bg-slate-200 border-slate-200': ! s.is_required }"
                                        x-text="s.is_required ? 'Required' : 'Optional'">{{ $req->is_required ? 'Required' : 'Optional' }}</button>
                            </form>
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline" @submit.prevent="send($el, 'toggle_expiry')">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_expiry" value="1" :disabled="busy"
                                        title="Click to toggle expiry-date tracking"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold transition border disabled:opacity-60 {{ $req->has_expiry ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200' : 'bg-white text-slate-400 hover:text-slate-600 border-slate-200' }}"
                                        :class="{ 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200': s.has_expiry, 'bg-white text-slate-400 hover:text-slate-600 border-slate-200': ! s.has_expiry }"
                                        x-text="s.has_expiry ? 'Tracks Expiry' : 'No Expiry'">{{ $req->has_expiry ? 'Tracks Expiry' : 'No Expiry' }}</button>
                            </form>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.document-requirements.toggle', $req) }}" class="inline" @submit.prevent="send($el)">
                                @csrf @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-2 py-0.5 rounded text-[11px] font-semibold disabled:opacity-60 {{ $req->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                        :class="{ 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100': s.is_active, 'bg-slate-100 text-slate-600 hover:bg-slate-200': ! s.is_active }"
                                        x-text="s.is_active ? 'Active' : 'Archived'">{{ $req->is_active ? 'Active' : 'Archived' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <script>
            // Requirement toggles save in the background and update only their own button.
            function docRequirement(state) {
                return {
                    s: state,
                    busy: false,
                    async send(form, field = null) {
                        if (this.busy) return;
                        this.busy = true;
                        const body = new FormData(form);
                        if (field) body.append(field, '1');
                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                body,
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                credentials: 'same-origin',
                            });
                            if (! res.ok) throw new Error(res.status);
                            const data = await res.json();
                            this.s = { is_required: data.is_required, has_expiry: data.has_expiry, is_active: data.is_active };
                        } catch (e) {
                            alert('That change could not be saved. Please refresh the page and try again.');
                        } finally {
                            this.busy = false;
                        }
                    },
                };
            }
        </script>
    </div>
</div>

{{-- Statutory Minimum Wage Schedules & JIC/CBA Overrides --}}
<div id="wage-schedules" class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Minimum Wage Floors (ECA No. 3 of 2019)</h2>
            <p class="text-xs text-slate-500">
                SI 48/2023 (General, <strong>{{ number_format($activeRule?->standard_monthly_hours ?: 208, 0) }} hrs/mo</strong>),
                SI 50/2023 (Shop, <strong>{{ number_format($activeRule?->shop_standard_monthly_hours ?: 195, 0) }} hrs/mo</strong>),
                Domestic &amp; SI 3/2025 (Transport). Night shift differential:
                <strong>+{{ number_format(($activeRule?->night_shift_multiplier ?? 0.15) * 100, 0) }}%</strong> (18:00–06:00).
            </p>
        </div>
        <div class="overflow-x-auto max-h-96 overflow-y-auto border border-slate-100 rounded-lg">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200 sticky top-0">
                    <tr>
                        <th class="px-3 py-2">Sector / Grade</th>
                        <th class="px-3 py-2 text-right">Monthly (K)</th>
                        <th class="px-3 py-2 text-right">Hourly (K)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($wageSchedules as $sectorKey => $grades)
                        <tr class="bg-sky-50/60">
                            <td colspan="3" class="px-3 py-1.5 font-bold text-navy-900 text-[11px] uppercase tracking-wide">
                                {{ \App\Support\StatutoryWageSchedule::SECTORS[$sectorKey] ?? ucfirst($sectorKey) }}
                            </td>
                        </tr>
                        @foreach($grades as $gradeKey => $row)
                            <tr>
                                <td class="px-3 py-1.5 text-slate-700">
                                    {{ $row['label'] ?? $gradeKey }}
                                    @if(! empty($row['note']))
                                        <span class="block text-[10px] text-slate-400">{{ $row['note'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-1.5 text-right tabular-nums font-semibold text-slate-900">
                                    {{ number_format((float) ($row['monthly'] ?? 0), 2) }}
                                </td>
                                <td class="px-3 py-1.5 text-right tabular-nums text-slate-600">
                                    {{ isset($row['hourly']) && $row['hourly'] !== null ? number_format((float) $row['hourly'], 2) : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">JIC / CBA Wage Scale Overrides</h2>
            <p class="text-xs text-slate-500">
                For sectors governed by Joint Industrial Councils (mining, construction, agriculture, hospitality, banking).
                An active CBA grade overrides the default statutory order minimum floor.
            </p>
        </div>

        @can('manage-settings')
        <form method="POST" action="{{ route('settings.cba-scales.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 mb-4 text-xs">
            @csrf
            <div class="sm:col-span-3">
                <label class="block font-semibold text-slate-700 mb-1">CBA / JIC Name *</label>
                <input name="cba_name" required placeholder="e.g. Mining JIC 2026" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-3">
                <label class="block font-semibold text-slate-700 mb-1">Sector</label>
                <input name="sector_name" placeholder="e.g. Mining, Construction" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Grade Code *</label>
                <input name="grade_code" required placeholder="e.g. grade_3" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-4">
                <label class="block font-semibold text-slate-700 mb-1">Grade Label *</label>
                <input name="grade_label" required placeholder="e.g. Operator Level 3" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Min Monthly (K) *</label>
                <input name="monthly_minimum" type="number" step="0.01" min="0" required placeholder="4500.00" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Min Hourly (K)</label>
                <input name="hourly_minimum" type="number" step="0.01" min="0" placeholder="Optional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
            </div>
            <div class="sm:col-span-2 flex items-end">
                <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white font-semibold">+ Add CBA Grade</button>
            </div>
        </form>
        @endcan

        @if($cbaScales->isEmpty())
            <div class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-500">
                No CBA overrides configured. Default statutory orders (SI 48/2023, SI 50/2023, SI 3/2025) apply to all non-exempt staff.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-2.5 py-2">CBA / Grade</th>
                            <th class="px-2.5 py-2 text-right">Monthly (K)</th>
                            <th class="px-2.5 py-2 text-right">Hourly (K)</th>
                            <th class="px-2.5 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($cbaScales as $scale)
                            <tr class="{{ $scale->is_active ? '' : 'opacity-50' }}">
                                <td class="px-2.5 py-2">
                                    <span class="font-semibold text-slate-900 block">{{ $scale->grade_label }}</span>
                                    <span class="text-[10px] text-slate-500">{{ $scale->cba_name }} · <code>{{ $scale->grade_code }}</code></span>
                                </td>
                                <td class="px-2.5 py-2 text-right tabular-nums font-semibold">{{ number_format($scale->monthly_minimum, 2) }}</td>
                                <td class="px-2.5 py-2 text-right tabular-nums text-slate-600">{{ $scale->hourly_minimum !== null ? number_format($scale->hourly_minimum, 2) : '—' }}</td>
                                <td class="px-2.5 py-2 text-right whitespace-nowrap space-x-1">
                                    @can('manage-settings')
                                        <form method="POST" action="{{ route('settings.cba-scales.toggle', $scale) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $scale->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $scale->is_active ? 'Active' : 'Off' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('settings.cba-scales.destroy', $scale) }}" class="inline" onsubmit="return confirm('Remove this CBA wage scale?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100">Remove</button>
                                        </form>
                                    @endcan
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
