@extends('layouts.app')
@section('title', 'Team — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 text-center sm:text-left">
    <div>
        <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-slate-500 hover:text-navy">← Settings</a>
        <h1 class="text-2xl font-bold text-slate-900">Team &amp; access</h1>
        <p class="text-sm text-slate-500">Who can work on {{ auth()->user()->company->name }}. Employees sign in to their own portal and are managed from <a href="{{ route('employees.index') }}" class="font-semibold text-accent hover:underline">Employees</a>.</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    {{-- Members --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Members</h2>
            <span class="text-xs text-slate-500">{{ $members->whereNull('deactivated_at')->count() }} active</span>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach($members as $member)
                @php($isMe = $member->is(auth()->user()))
                <li class="px-5 py-4 flex flex-col md:flex-row md:items-center gap-3 {{ $member->deactivated_at ? 'bg-slate-50 opacity-70' : '' }}">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <span class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center text-sm font-bold {{ $member->isAdmin() ? 'bg-navy text-white' : 'bg-accent/15 text-navy' }}">{{ $member->initials() }}</span>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 truncate">{{ $member->name }} @if($isMe)<span class="text-xs font-normal text-slate-400">(you)</span>@endif</div>
                            <div class="text-xs text-slate-500 truncate">{{ $member->email }}{{ $member->job_title ? ' • '.$member->job_title : '' }}</div>
                            <div class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                                <span class="px-2 py-0.5 rounded-full {{ $member->isAdmin() ? 'bg-navy/10 text-navy' : 'bg-accent/15 text-navy' }}">{{ $member->roleLabel() }}</span>
                                @if($member->deactivated_at)
                                    <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">Access removed</span>
                                @elseif(! $member->email_verified_at)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Invitation pending</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @unless($isMe)
                        <div class="flex flex-wrap items-center justify-center md:justify-end gap-2 text-xs">
                            @if(! $member->deactivated_at)
                                <form method="POST" action="{{ route('settings.team.update', $member) }}" class="flex items-center gap-1.5">
                                    @csrf @method('PATCH')
                                    <select name="role" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs font-semibold" aria-label="Role for {{ $member->name }}">
                                        @foreach($roles as $value => $label)
                                            <option value="{{ $value }}" @selected($member->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                @if(! $member->email_verified_at)
                                    <form method="POST" action="{{ route('settings.team.resend', $member) }}">
                                        @csrf
                                        <button class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Resend invite</button>
                                    </form>
                                @endif
                                @if($member->hasTwoFactor() && ! $member->is(auth()->user()))
                                    <form method="POST" action="{{ route('settings.team.reset-two-factor', $member) }}" onsubmit="return confirm('Reset {{ addslashes($member->name) }}\'s two-factor sign-in? They will set up their authenticator app again.')">
                                        @csrf
                                        <button class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Reset 2FA</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('settings.team.deactivate', $member) }}" onsubmit="return confirm('Remove {{ addslashes($member->name) }}\'s access? They will be signed out.')">
                                    @csrf
                                    <button class="px-2.5 py-1.5 rounded-lg text-red-600 hover:bg-red-50 font-semibold">Remove access</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('settings.team.reactivate', $member) }}">
                                    @csrf
                                    <button class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-white font-semibold text-slate-700">Restore access</button>
                                </form>
                            @endif
                        </div>
                    @endunless
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Invite + role guide --}}
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-base font-bold text-slate-900 mb-1">Invite a colleague</h2>
            <p class="text-xs text-slate-500 mb-4">They get an email to create their own password.</p>
            <form method="POST" action="{{ route('settings.team.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="team-name">Full name</label>
                    <input id="team-name" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="team-email">Work email</label>
                    <input id="team-email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="team-title">Job title <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="team-title" name="job_title" value="{{ old('job_title') }}" placeholder="e.g. Finance Manager" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="team-role">Role</label>
                    <select id="team-role" name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', 'hr') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="w-full px-4 py-2.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Send invitation</button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-xs text-slate-600 space-y-3">
            <div>
                <div class="font-bold text-navy text-sm">Admin</div>
                Directors, managers, founders. Everything, including approving &amp; locking payroll, marking it paid, approving bank changes and loans, company settings and this team page.
            </div>
            <div>
                <div class="font-bold text-navy text-sm">HR / Accountant</div>
                Employees, contracts, documents, leave and loans; prepares payroll runs and downloads returns. Cannot approve payroll or change company settings.
            </div>
        </div>
    </div>
</div>
@endsection
