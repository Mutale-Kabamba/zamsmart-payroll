@extends('layouts.platform')

@section('title', 'Email & Delivery')

@section('content')
<p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> System configuration</p>
<h1 class="mt-2 text-3xl font-bold text-navy-900">Email &amp; <span class="font-light text-accent">delivery.</span></h1>
<p class="mt-2 max-w-3xl text-slate-600">Platform-wide SMTP configuration, sending limits, test delivery, and email template previews. Visible only to ZamSmart Super Admins.</p>

<div class="mt-8 bg-white rounded-xl border border-slate-200 overflow-hidden max-w-4xl">
    <div class="grid grid-cols-1 lg:grid-cols-3">
        <div class="lg:col-span-2 p-6 space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Mail Server Status</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Used for payslips, portal logins, and document requests. Credentials are set in the server's <code class="bg-slate-100 px-1 rounded">.env</code> file.</p>
                </div>
                @if($mailStatus['is_configured'])
                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Configured</span>
                @elseif($mailStatus['mailer'] === 'log')
                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Log only</span>
                @else
                    <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Incomplete</span>
                @endif
            </div>

            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-5 gap-y-3 text-xs pt-4 border-t border-slate-100">
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Provider</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $mailStatus['is_gmail'] ? 'Gmail (SMTP)' : strtoupper($mailStatus['mailer']) }}</dd>
                </div>
                @if($mailStatus['mailer'] === 'smtp')
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Server</dt>
                        <dd class="font-semibold text-slate-800 mt-0.5 font-mono">{{ $mailStatus['host'] ? $mailStatus['host'].':'.$mailStatus['port'] : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Account</dt>
                        <dd class="font-semibold text-slate-800 mt-0.5 truncate">{{ $mailStatus['username'] ?: '—' }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Sends as</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5 truncate">{{ $mailStatus['from_name'] }} &lt;{{ $mailStatus['from_address'] ?: 'not set' }}&gt;</dd>
                </div>
            </dl>

            <div class="rounded-lg bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-xs text-slate-600">
                <strong class="text-slate-800">Email verification:</strong>
                @if($mailStatus['verification_required'])
                    <span class="font-semibold text-emerald-700">On</span> — employer sign-ups, employee portal logins, and changed email addresses must be confirmed with a link valid for <strong>{{ \App\Mail\VerifyEmailMail::expiryLabel($mailStatus['verification_expire']) }}</strong>.
                @else
                    <span class="font-semibold text-amber-700">Off</span> (<code class="text-[11px] bg-white px-1 rounded">AUTH_EMAIL_VERIFICATION=false</code>).
                @endif
            </div>

            @if($mailStatus['mailer'] === 'smtp' && ! $mailStatus['is_configured'])
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                    Set <code class="bg-white px-1 rounded font-mono">MAIL_USERNAME</code> and <code class="bg-white px-1 rounded font-mono">MAIL_PASSWORD</code> in <code class="bg-white px-1 rounded font-mono">.env</code>, then run <code class="bg-white px-1 rounded font-mono">php artisan config:clear</code>.
                </div>
            @endif
            @if($mailStatus['is_gmail'])
                <p class="text-[11px] text-slate-500">
                    <strong>Gmail sending limits:</strong> ~500 emails/day on personal accounts, 2,000/day on Google Workspace.
                </p>
            @endif
        </div>

        <div class="bg-slate-50/80 border-t lg:border-t-0 lg:border-l border-slate-200 p-6 flex flex-col justify-between gap-5">
            <form method="POST" action="{{ route('platform.email.test') }}" class="space-y-2.5">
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
                        <a href="{{ route('platform.email.preview', $key) }}" target="_blank"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-accent hover:text-navy-900 font-medium transition">
                            {{ $label }} <span class="text-slate-400 text-[10px]">↗</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
