@extends($layout)
@section('title', 'My Profile — ZamSmart Payroll')

@section('content')
@php
    $hasAvatar = ! empty($user->avatar_path);
    $roleBadgeColor = match($user->role) {
        \App\Models\User::ROLE_SUPER_ADMIN => 'bg-accent/20 text-accent-light border-accent/40',
        \App\Models\User::ROLE_ADMIN => 'bg-emerald-500/20 text-emerald-200 border-emerald-400/30',
        default => 'bg-white/15 text-white border-white/25',
    };
@endphp

{{-- Modern Profile Hero Banner --}}
<div class="relative overflow-hidden rounded-2xl bg-navy-900 text-white p-6 sm:p-8 mb-6 ">
    <div class="pointer-events-none absolute right-[8%] top-0 h-full w-48 bg-navy-900" style="clip-path: polygon(40% 0, 100% 0, 60% 100%, 0 100%);"></div>

    <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
            {{-- Avatar / Initials --}}
            <div class="relative shrink-0">
                @if($hasAvatar)
                    <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}"
                         alt="{{ $user->name }}"
                         class="h-20 w-20 rounded-2xl object-cover border-2 border-accent ">
                @else
                    <div class="h-20 w-20 rounded-2xl bg-accent/25 border-2 border-accent/60 flex items-center justify-center text-2xl font-bold text-white tracking-wide ">
                        {{ $user->initials() }}
                    </div>
                @endif
                <span class="absolute -bottom-1.5 -right-1.5 h-5 w-5 rounded-full bg-emerald-400 border-2 border-navy-900" title="Active"></span>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ $user->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold uppercase tracking-wider {{ $roleBadgeColor }}">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <p class="text-sm text-white/75 mt-1">
                    {{ $user->email }}
                    @if($user->isSuperAdmin())
                        • ZamSmart Platform Operator
                    @elseif($user->isEmployerStaff() && $user->company)
                        • {{ $user->company->name }}
                    @elseif($employee)
                        • {{ $employee->job_title }} ({{ $employee->staff_no }})
                    @endif
                </p>
                @if($user->job_title && ($user->isSuperAdmin() || $user->isEmployerStaff()))
                    <p class="text-xs text-accent-light mt-0.5 font-medium">{{ $user->job_title }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center md:justify-end gap-2">
            <a href="{{ $user->isSuperAdmin() ? route('platform.dashboard') : ($user->isEmployerStaff() ? route('dashboard') : route('portal.index')) }}" class="px-4 py-2 rounded-lg border border-white/30 bg-white/10 hover:bg-white hover:text-navy-900 text-xs font-semibold text-white transition">
                ← Back to Workspace
            </a>
        </div>
    </div>

    {{-- Role-Specific KPI Strip --}}
    <div class="relative mt-6 pt-5 border-t border-white/10 grid grid-cols-2 lg:grid-cols-4 gap-3 text-center sm:text-left">
        @if($user->isSuperAdmin())
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Pending Verifications</div>
                <div class="text-xl font-bold text-accent-light tabular-nums mt-0.5">{{ $stats['pending_employers'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Verified Employers</div>
                <div class="text-xl font-bold text-white tabular-nums mt-0.5">{{ $stats['approved_employers'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Active Statutory Rule</div>
                <div class="text-sm font-semibold text-white mt-1 truncate">{{ $stats['active_rule'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Data Privacy Scope</div>
                <div class="text-sm font-semibold text-emerald-300 mt-1">Zero Operational Access</div>
            </div>
        @elseif($user->isEmployerStaff())
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Active Staff</div>
                <div class="text-xl font-bold text-white tabular-nums mt-0.5">{{ $stats['active_employees'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Latest Payroll</div>
                <div class="text-xl font-bold text-accent-light tabular-nums mt-0.5">{{ $stats['latest_period'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Docs Pending Review</div>
                <div class="text-xl font-bold text-white tabular-nums mt-0.5">{{ $stats['pending_doc_reviews'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Company Status</div>
                <div class="text-sm font-bold text-emerald-300 uppercase mt-1">{{ $user->company?->status ?? 'Approved' }}</div>
            </div>
        @else
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Annual Leave Balance</div>
                <div class="text-xl font-bold text-accent-light tabular-nums mt-0.5">{{ $stats['leave_balance'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Available Payslips</div>
                <div class="text-xl font-bold text-white tabular-nums mt-0.5">{{ $stats['payslips_count'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Docs Action Required</div>
                <div class="text-xl font-bold {{ $stats['pending_docs'] > 0 ? 'text-amber-300' : 'text-emerald-300' }} tabular-nums mt-0.5">{{ $stats['pending_docs'] }}</div>
            </div>
            <div class="rounded-xl bg-white/5 border border-white/10 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wider text-white/60 font-semibold">Contract Type</div>
                <div class="text-sm font-semibold text-white mt-1">{{ $stats['contract_type'] }}</div>
            </div>
        @endif
    </div>
</div>

{{-- Main 2-Column Profile Grid --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Left 2/3: Personal Info + Security --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Account Details Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 ">
            <div class="mb-5 pb-3 border-b border-slate-100">
                <h2 class="text-base font-bold text-navy-900">Account Information</h2>
                <p class="text-xs text-slate-500 mt-0.5">Update your name, contact details, and profile photo.</p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PATCH')

                {{-- Profile Photo Upload --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    @if($hasAvatar)
                        <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}"
                             class="h-14 w-14 rounded-xl object-cover border border-slate-300 shrink-0 mx-auto sm:mx-0">
                    @else
                        <div class="h-14 w-14 rounded-xl bg-navy-900 text-white flex items-center justify-center text-lg font-bold shrink-0 mx-auto sm:mx-0">
                            {{ $user->initials() }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Profile Photo (JPG, PNG, WebP — max 2MB)</label>
                        <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp"
                               class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-navy-900 file:text-white hover:file:bg-navy-700">
                        @if($hasAvatar)
                            <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-rose-600">
                                <span>Remove current photo</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address *</label>
                        <input name="email" type="email" value="{{ old('email', $user->email) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phone / WhatsApp</label>
                        <input name="phone" value="{{ old('phone', $user->phone ?: $employee?->whatsapp_phone) }}" placeholder="e.g. 260977000000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    @if($user->isSuperAdmin() || $user->isEmployerStaff())
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Title / Role Description</label>
                            <input name="job_title" value="{{ old('job_title', $user->job_title) }}"
                                   placeholder="{{ $user->isSuperAdmin() ? 'e.g. Platform Verification Officer' : 'e.g. HR & Payroll Manager' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Job Title (HR-Managed)</label>
                            <input value="{{ $employee?->job_title ?? '—' }}" disabled
                                   class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                        </div>
                    @endif
                </div>

                <div class="pt-2 flex justify-center sm:justify-end">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold">
                        Save Profile Changes
                    </button>
                </div>
            </form>
        </div>

        {{-- Password & Security Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 ">
            <div class="mb-5 pb-3 border-b border-slate-100">
                <h2 class="text-base font-bold text-navy-900">Password & Security</h2>
                <p class="text-xs text-slate-500 mt-0.5">Use at least 8 characters with letters and numbers to keep your account secure.</p>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Current Password *</label>
                    <input name="current_password" type="password" required autocomplete="current-password"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">New Password *</label>
                        <input name="password" type="password" required autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password *</label>
                        <input name="password_confirmation" type="password" required autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                </div>

                <div class="pt-2 flex justify-center sm:justify-end">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
                        Update Password
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-navy-900">Two-factor sign-in
                        @if($user->hasTwoFactor())
                            <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">On</span>
                        @else
                            <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">Off</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-500">A code from an authenticator app on your phone, as well as your password.</p>
                </div>
                <a href="{{ route('two-factor.show') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ $user->hasTwoFactor() ? 'Manage' : 'Set up' }}</a>
            </div>
        </div>
    </div>

    {{-- Appearance & Display Preferences (instant, saved on this device) --}}
    <div class="mt-6 bg-white rounded-2xl border border-slate-200 p-6"
         x-data="{
             mode: window.zsDisplay ? window.zsDisplay.mode() : 'light',
             scale: window.zsDisplay ? window.zsDisplay.scale() : 'md',
             pickMode(m) { this.mode = m; window.zsDisplay && window.zsDisplay.setMode(m); },
             pickScale(s) { this.scale = s; window.zsDisplay && window.zsDisplay.setScale(s); }
         }">
        <div class="mb-4 pb-3 border-b border-slate-100">
            <h2 class="text-base font-bold text-navy-900">Appearance &amp; Display</h2>
            <p class="text-xs text-slate-500 mt-0.5">Customize your theme and text size — changes apply immediately and save on this browser.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <p class="text-xs font-semibold text-slate-700 mb-2">Theme Mode</p>
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 gap-1">
                    <button type="button" @click="pickMode('light')"
                            :class="mode === 'light' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors">
                        Light
                    </button>
                    <button type="button" @click="pickMode('dark')"
                            :class="mode === 'dark' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors">
                        Dark
                    </button>
                </div>
            </div>

            <div>
                <p class="text-xs font-semibold text-slate-700 mb-2">View Size</p>
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 gap-1">
                    <button type="button" @click="pickScale('sm')"
                            :class="scale === 'sm' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors">
                        Small
                    </button>
                    <button type="button" @click="pickScale('md')"
                            :class="scale === 'md' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors">
                        Medium
                    </button>
                    <button type="button" @click="pickScale('lg')"
                            :class="scale === 'lg' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-lg text-xs font-semibold transition-colors">
                        Large
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Right 1/3: Role-Specific Context Card --}}
    <div class="space-y-6">
        @if($user->isSuperAdmin())
            {{-- Super Admin Governance Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 ">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-sky-50 text-navy-800 text-[11px] font-bold uppercase tracking-wider mb-3">
                    Platform Governance
                </div>
                <h2 class="text-base font-bold text-navy-900">Super Admin Scope</h2>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Your account manages employer onboarding, verification, account status, and Zambia's national statutory rule versions.
                </p>

                <div class="mt-4 p-3.5 rounded-xl bg-sky-50/80 border-l-4 border-accent text-xs text-slate-700 leading-relaxed">
                    <strong>Zero Operational Visibility:</strong> By design, Super Admins cannot view or access employer staff lists, salaries, payroll runs, payslips, or employee documents.
                </div>

                <div class="mt-5 space-y-2">
                    <a href="{{ route('platform.employers.index') }}" class="block w-full text-center px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">
                        Manage Employers Queue
                    </a>
                    <a href="{{ route('platform.statutory-rules.index') }}" class="block w-full text-center px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                        Configure Statutory Rules
                    </a>
                </div>
            </div>
        @elseif($user->isEmployerStaff())
            {{-- Employer Admin Organization Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 ">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-navy-800 text-[11px] font-bold uppercase tracking-wider">Organization</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase">
                        {{ $user->company?->status ?? 'Approved' }}
                    </span>
                </div>
                <h2 class="text-base font-bold text-navy-900">{{ $user->company?->name ?? 'Company Profile' }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $user->company?->address ?: 'Address not configured' }}</p>

                <dl class="mt-4 divide-y divide-slate-100 text-xs">
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">ZRA TPIN</dt>
                        <dd class="font-semibold text-slate-800 tabular-nums">{{ $user->company?->tpin ?: '—' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">NAPSA Employer #</dt>
                        <dd class="font-semibold text-slate-800 tabular-nums">{{ $user->company?->napsa_employer_no ?: '—' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">NHIMA Employer #</dt>
                        <dd class="font-semibold text-slate-800 tabular-nums">{{ $user->company?->nhima_employer_no ?: '—' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Monthly Pay Day</dt>
                        <dd class="font-semibold text-slate-800">Day {{ $user->company?->pay_day ?? 28 }}</dd>
                    </div>
                </dl>

                <div class="mt-5 space-y-2">
                    <a href="{{ route('settings.index') }}" class="block w-full text-center px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">
                        Company & Statutory Settings
                    </a>
                    <a href="{{ route('employees.index') }}" class="block w-full text-center px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                        Manage Employees
                    </a>
                </div>
            </div>
        @else
            {{-- Employee HR & Statutory Record Card --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 ">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-sky-50 text-navy-800 text-[11px] font-bold uppercase tracking-wider mb-3">
                    Employment Record
                </div>
                <h2 class="text-base font-bold text-navy-900">{{ $user->company?->name ?? 'Employer' }}</h2>
                @if($employee)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $employee->job_title }} {{ $employee->department ? "• {$employee->department}" : '' }}</p>

                    @php
                        $rawAcct = (string) ($employee->bank_account_no ?? '');
                        $maskedAcct = strlen($rawAcct) > 4 ? str_repeat('•', max(4, strlen($rawAcct) - 4)).substr($rawAcct, -4) : ($rawAcct ?: '—');
                    @endphp

                    <dl class="mt-4 divide-y divide-slate-100 text-xs">
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">Staff Number</dt>
                            <dd class="font-semibold text-slate-800">{{ $employee->staff_no }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">Hire Date</dt>
                            <dd class="font-semibold text-slate-800">{{ $employee->hire_date?->format('d M Y') ?: '—' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">NRC Number</dt>
                            <dd class="font-semibold text-slate-800 tabular-nums">{{ $employee->nrc_number ?: '—' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">ZRA TPIN</dt>
                            <dd class="font-semibold text-slate-800 tabular-nums">{{ $employee->tpin ?: '—' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">NAPSA SSN</dt>
                            <dd class="font-semibold text-slate-800 tabular-nums">{{ $employee->napsa_ssn ?: '—' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">NHIMA #</dt>
                            <dd class="font-semibold text-slate-800 tabular-nums">{{ $employee->nhima_number ?: '—' }}</dd>
                        </div>
                        <div class="py-2 flex justify-between gap-2">
                            <dt class="text-slate-500">Payout Account</dt>
                            <dd class="font-semibold text-slate-800">{{ $employee->bank_name ?: strtoupper($employee->payment_method) }} ({{ $maskedAcct }})</dd>
                        </div>
                    </dl>

                    <p class="mt-4 text-[11px] text-slate-500 bg-slate-50 rounded-lg p-3 border border-slate-200/70">
                        Need to update your NRC, TPIN, NAPSA/NHIMA numbers, or bank account? Please contact your HR Administrator.
                    </p>
                @else
                    <p class="text-xs text-slate-500 mt-2">Your user account is not linked to an employee record yet.</p>
                @endif

                <div class="mt-5">
                    <a href="{{ route('portal.index') }}" class="block w-full text-center px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">
                        Go to Payslips & Documents
                    </a>
                </div>
            </div>
        @endif

        {{-- Account Activity Metadata --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5  text-xs text-slate-600 space-y-2">
            <div class="flex justify-between">
                <span class="text-slate-500">Account Role</span>
                <span class="font-semibold text-navy-900">{{ $user->roleLabel() }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Member Since</span>
                <span class="font-semibold text-slate-800">{{ $user->created_at?->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Last Updated</span>
                <span class="font-semibold text-slate-800">{{ $user->updated_at?->diffForHumans() }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
