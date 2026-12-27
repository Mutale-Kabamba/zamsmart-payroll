@extends('layouts.app')
@section('title', 'Roles & Permissions — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Roles &amp; Permissions</h1>
        <p class="text-sm text-slate-500 mt-0.5">Define access levels for your team and use them to control who initiates, prepares, checks, and approves each action.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('settings.approvals.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
            Approval Matrix →
        </a>
        <a href="{{ route('settings.team.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
            Team &amp; Access →
        </a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    {{-- Existing Roles List --}}
    <div class="xl:col-span-2 space-y-4">
        @foreach($roles as $role)
            @php
                $isAll = in_array('*', $role->permissions ?? [], true);
                $assignedCount = (int) ($memberCounts[$role->id] ?? 0);
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5" x-data="{ editing: false }">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $role->name }}</h2>
                            @if($role->is_system)
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-600">Built-in</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-sky-50 text-[10px] font-bold uppercase tracking-wider text-navy-900">Custom</span>
                            @endif
                            @if($assignedCount > 0)
                                <span class="text-[11px] text-slate-500">{{ $assignedCount }} {{ str('member')->plural($assignedCount) }}</span>
                            @endif
                        </div>
                        @if($role->description)
                            <p class="text-xs text-slate-500 mt-1">{{ $role->description }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('settings.roles.clone', $role) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                Clone
                            </button>
                        </form>
                        @if(! ($role->is_system && $role->slug === 'admin'))
                            <button type="button" @click="editing = !editing" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 transition">
                                <span x-show="!editing">Edit Permissions</span>
                                <span x-show="editing" x-cloak>Close</span>
                            </button>
                        @endif
                        @if(! $role->is_system)
                            <form method="POST" action="{{ route('settings.roles.destroy', $role) }}" onsubmit="return confirm('Delete custom role {{ addslashes($role->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                    Delete
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-1.5" x-show="!editing">
                    @if($isAll)
                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-[11px] font-semibold text-emerald-700">Full organization access (all permissions)</span>
                    @elseif(empty($role->permissions))
                        <span class="text-xs text-slate-400">No permissions assigned yet.</span>
                    @else
                        @foreach($role->permissions as $perm)
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-[11px] font-medium text-slate-700">{{ $perm }}</span>
                        @endforeach
                    @endif
                </div>

                @if(! ($role->is_system && $role->slug === 'admin'))
                    <form method="POST" action="{{ route('settings.roles.update', $role) }}" x-show="editing" x-cloak class="mt-4 pt-4 border-t border-slate-200 space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Role Name</label>
                                <input name="name" value="{{ $role->name }}" @readonly($role->is_system) required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm {{ $role->is_system ? 'bg-slate-50 text-slate-500' : 'bg-white' }}">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
                                <input name="description" value="{{ $role->description }}"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($permissionGroups as $groupLabel => $perms)
                                <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3 space-y-1.5">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">{{ $groupLabel }}</div>
                                    @foreach($perms as $key => $label)
                                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $key }}"
                                                   @checked($role->hasPermission($key))
                                                   class="rounded border-slate-300">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold transition">
                                Save Role Permissions
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Create Custom Org Role --}}
    <div>
        <form method="POST" action="{{ route('settings.roles.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4 lg:sticky lg:top-6">
            @csrf
            <div>
                <h2 class="text-base font-bold text-slate-900">Create Custom Role</h2>
                <p class="text-xs text-slate-500 mt-0.5">e.g. Branch HR, Chief Accountant, Internal Auditor, Board Treasurer.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role Name</label>
                <input name="name" required placeholder="e.g. Finance Checker" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Description (optional)</label>
                <input name="description" placeholder="Reviews payroll & checks variances" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                @foreach($permissionGroups as $groupLabel => $perms)
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3 space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">{{ $groupLabel }}</div>
                        @foreach($perms as $key => $label)
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="rounded border-slate-300">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold transition">
                Create Custom Role
            </button>
        </form>
    </div>
</div>
@endsection
