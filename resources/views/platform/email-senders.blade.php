@extends('layouts.platform')

@section('title', 'Employer Email Senders')

@section('content')
<p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Super Admin Preview</p>
<h1 class="mt-2 text-3xl font-bold text-navy-900">Employer email <span class="font-light text-accent">senders.</span></h1>
<p class="mt-2 max-w-3xl text-slate-600">Set who an employer's payslips, approvals, contracts and invites come from: their name and reply-to on ZamSmart's server, or their own mail server and From address. Employers can't see this yet. Only mail settings are shown here, never employee or payroll data.</p>

@if (session('success'))
    <div class="mt-6 max-w-5xl rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mt-6 max-w-5xl rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="mt-6 max-w-5xl rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
        <ul class="list-disc pl-5 space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Employers --}}
    <div class="lg:col-span-4">
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 text-xs font-bold uppercase tracking-wider text-slate-500">Employers ({{ $companies->count() }})</div>
            <div class="divide-y divide-slate-100 max-h-[70vh] overflow-y-auto">
                @foreach ($companies as $c)
                    @php $s = $settings[$c->id] ?? null; @endphp
                    <a href="{{ route('platform.email-senders.index', ['company' => $c->id]) }}"
                       class="block px-4 py-3 transition {{ $company && $company->id === $c->id ? 'bg-sky-50 border-l-4 border-accent' : 'hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-navy-900 truncate">{{ $c->name }}</span>
                            @if (! $s)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Default</span>
                            @elseif ($s->mode === 'smtp' && $s->isFailing())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700">Failing</span>
                            @elseif ($s->mode === 'smtp' && $s->verified_at)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700">Own server</span>
                            @elseif ($s->mode === 'smtp')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700">Not verified</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700">Branded</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="lg:col-span-8">
        @if (! $company)
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">Pick an employer to set their email sender.</div>
        @else
            @php
                $isSmtp = old('mode', $setting->mode) === 'smtp';
                $input = 'field text-sm';
                $label = 'block text-xs font-semibold text-slate-700 mb-1';
            @endphp
            <div class="space-y-5" x-data="{ mode: @js($isSmtp ? 'smtp' : 'platform'), host: @js(old('smtp_host', $setting->smtp_host)), port: @js((string) old('smtp_port', $setting->smtp_port ?: 587)), encryption: @js(old('smtp_encryption', $setting->smtp_encryption ?: 'tls')), presets: @js($presets), usePreset(key) { const p = this.presets[key]; if (p) { this.host = p.host; this.port = String(p.port); this.encryption = p.encryption; } } }">

                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ $company->name }}: what their employees see</h2>
                        @if ($sender->ownServer)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Their own mail server · verified</span>
                        @elseif ($setting->exists && $setting->mode === 'smtp' && $setting->isFailing())
                            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">Failing since {{ $setting->failed_at?->format('j M, H:i') }} · using ZamSmart</span>
                        @elseif ($setting->exists && $setting->mode === 'smtp')
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">Not in use yet · using ZamSmart</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">ZamSmart's server</span>
                        @endif
                    </div>
                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-[110px_1fr] gap-x-4 gap-y-1.5 text-sm">
                        <dt class="text-slate-500">From</dt>
                        <dd class="font-semibold text-navy-900 break-all">{{ $sender->from['name'] }} &lt;{{ $sender->from['address'] }}&gt;</dd>
                        <dt class="text-slate-500">Replies go to</dt>
                        <dd class="font-semibold text-navy-900 break-all">{{ $sender->replyTo['address'] ?? 'Not set' }}</dd>
                    </dl>
                    @if ($setting->exists && $setting->mode === 'smtp' && ! $hasPlanFeature)
                        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Their plan doesn't include their own mail server, so it won't be used until they move to Enterprise or Custom.</p>
                    @endif
                    @if ($setting->last_error && $setting->mode === 'smtp')
                        <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">Last error from their server: {{ \Illuminate\Support\Str::limit($setting->last_error, 240) }}</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('platform.email-senders.update', $company) }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Sender name &amp; replies</h2>
                            <p class="text-xs text-slate-500">On ZamSmart's server the sender shows as "{name} via ZamSmart", so emails still pass spam checks.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="{{ $label }}">Sender name</label>
                                <input name="from_name" value="{{ old('from_name', $setting->from_name) }}" maxlength="80" placeholder="{{ $company->name }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="{{ $label }}">Reply-to email</label>
                                <input type="email" name="reply_to_address" value="{{ old('reply_to_address', $setting->reply_to_address) }}" placeholder="{{ $company->email ?: 'hr@company.co.zm' }}" class="{{ $input }}">
                                <p class="mt-1 text-[11px] text-slate-500">Blank: replies go to the company email{{ $company->email ? ' ('.$company->email.')' : '' }}.</p>
                            </div>
                            <div>
                                <label class="{{ $label }}">Reply-to name</label>
                                <input name="reply_to_name" value="{{ old('reply_to_name', $setting->reply_to_name) }}" maxlength="80" placeholder="e.g. HR Department" class="{{ $input }}">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Their own mail server</h2>
                            <p class="text-xs text-slate-500">Send from their own address (e.g. payroll@company.co.zm) through Microsoft 365, Google Workspace or their host. Enterprise and Custom plans.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                            <input type="checkbox" :checked="mode === 'smtp'" @change="mode = $event.target.checked ? 'smtp' : 'platform'">
                            Send through their own mail server
                        </label>

                        <div x-show="mode === 'smtp'" x-cloak class="space-y-4">
                            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                @foreach ($presets as $key => $preset)
                                    <button type="button" @click="usePreset(@js($key))" class="btn btn-ghost py-1.5 px-3 text-xs">{{ $preset['label'] }}</button>
                                @endforeach
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="{{ $label }}">From address</label>
                                    <input type="email" name="from_address" value="{{ old('from_address', $setting->from_address) }}" placeholder="payroll@company.co.zm" class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Server (SMTP host)</label>
                                    <input name="smtp_host" x-model="host" placeholder="smtp.office365.com" class="{{ $input }}">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="{{ $label }}">Port</label>
                                        <select name="smtp_port" x-model="port" class="{{ $input }}">
                                            @foreach (\App\Models\CompanyMailSetting::PORTS as $p)
                                                <option value="{{ $p }}">{{ $p }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">Security</label>
                                        <select name="smtp_encryption" x-model="encryption" class="{{ $input }}">
                                            @foreach (\App\Models\CompanyMailSetting::ENCRYPTIONS as $value => $text)
                                                <option value="{{ $value }}">{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="{{ $label }}">Username</label>
                                    <input name="smtp_username" value="{{ old('smtp_username', $setting->smtp_username) }}" autocomplete="off" placeholder="usually the full mailbox address" class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Password <span class="font-normal text-slate-400">(encrypted at rest)</span></label>
                                    <input type="password" name="smtp_password" autocomplete="new-password" placeholder="{{ filled($setting->getRawOriginal('smtp_password')) ? '•••••••• saved: leave blank to keep' : 'app password recommended' }}" class="{{ $input }}">
                                </div>
                            </div>
                            <p class="rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-600">
                                After saving, press <strong>Send test email</strong>. Their server is used only once a test gets through; until then, and whenever it fails, their emails go out through ZamSmart.
                                Their domain's SPF and DKIM records must allow this server, or emails may land in spam.
                            </p>
                        </div>
                    </div>

                    <button class="btn btn-primary">Save email sender</button>
                </form>

                @if ($setting->exists)
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($setting->mode === 'smtp' && $setting->hasServer())
                            <form method="POST" action="{{ route('platform.email-senders.test', $company) }}">
                                @csrf
                                <button class="btn btn-ghost">Send test email to {{ auth()->user()->email }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('platform.email-senders.reset', $company) }}" onsubmit="return confirm('Remove {{ addslashes($company->name) }}\'s sender settings? Their emails go back to the standard ZamSmart sender.')">
                            @csrf
                            <button class="btn btn-ghost text-rose-700">Reset to ZamSmart default</button>
                        </form>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
