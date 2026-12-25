@extends('layouts.platform')
@section('title', 'Overview')

@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $stats = [
        ['Employers to verify', $employerCounts['pending'] ?? 0, route('platform.employers.index'), ($employerCounts['approved'] ?? 0).' approved', ($employerCounts['pending'] ?? 0) > 0],
        ['New enquiries', $newInquiries, route('platform.inquiries.index', ['status' => 'new']), $openInquiries.' awaiting reply', $newInquiries > 0],
        ['Published items', $publishedCount, route('platform.publications.index'), $draftCount.' '.str('draft')->plural($draftCount), false],
        ['Document downloads', number_format($downloads), route('platform.publications.index', ['type' => 'document']), $faqCount.' FAQs live', false],
    ];
@endphp

@section('content')
    <x-platform.header eyebrow="Overview" :title="$greeting.','" :accent="strtok(auth()->user()->name, ' ').'.'">
        Employer verification and everything on the public website, in one place.
        <x-slot:actions>
            <a href="{{ route('platform.publications.create', ['type' => 'news']) }}" class="btn btn-ghost">+ News post</a>
            <a href="{{ route('home') }}" target="_blank" class="btn btn-primary">View website ↗</a>
        </x-slot:actions>
    </x-platform.header>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($stats as [$label, $value, $url, $sub, $highlight])
            <a href="{{ $url }}" class="card group p-5 transition hover:border-accent hover:shadow-lg hover:shadow-navy-950/5 {{ $highlight ? 'ring-1 ring-accent/40' : '' }}">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                <p class="mt-3 flex items-baseline gap-2">
                    <span class="text-4xl font-bold tabular-nums text-navy-900">{{ $value }}</span>
                    @if($highlight)<span class="h-2 w-2 rounded-full bg-accent animate-pulse"></span>@endif
                </p>
                <p class="mt-1 text-sm text-slate-500 group-hover:text-accent transition">{{ $sub }} →</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-navy-900">Latest enquiries</h2>
                <a href="{{ route('platform.inquiries.index') }}" class="text-sm font-semibold text-accent hover:text-navy-900">Inbox →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse($latestInquiries as $inquiry)
                    <li>
                        <a href="{{ route('platform.inquiries.show', $inquiry) }}" class="flex items-start gap-3 px-5 py-3.5 hover:bg-slate-50">
                            <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy-900 text-xs font-bold text-white">{{ strtoupper(substr($inquiry->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="truncate font-semibold text-navy-900">{{ $inquiry->name }}</span>
                                    <span class="shrink-0 text-xs text-slate-400">{{ $inquiry->created_at->diffForHumans() }}</span>
                                </span>
                                <span class="block truncate text-sm text-slate-500">{{ $inquiry->topic }} — {{ $inquiry->message }}</span>
                            </span>
                            @if($inquiry->status === 'new')<span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-accent"></span>@endif
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No enquiries yet. Messages from the contact page will appear here.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-navy-900">Employers awaiting verification</h2>
                <a href="{{ route('platform.employers.index') }}" class="text-sm font-semibold text-accent hover:text-navy-900">All employers →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse($pendingEmployers as $employer)
                    <li>
                        <a href="{{ route('platform.employers.show', $employer) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-slate-50">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-navy-900">{{ $employer->name }}</span>
                                <span class="block text-sm text-slate-500">TPIN {{ $employer->tpin ?: '—' }} · submitted {{ $employer->submitted_at?->diffForHumans() ?? '—' }}</span>
                            </span>
                            <span class="shrink-0 text-sm font-semibold text-accent">Review →</span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">Nothing to verify. You're all caught up.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-navy-900">Recent activity</h2>
                <a href="{{ route('platform.activity') }}" class="text-sm font-semibold text-accent hover:text-navy-900">Activity log →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse($activity as $entry)
                    <li class="flex items-start gap-3 px-5 py-3">
                        <span class="mt-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $entry->areaLabel() }}</span>
                        <span class="min-w-0 flex-1 text-sm">
                            @if($entry->url)<a href="{{ $entry->url }}" class="text-slate-700 hover:text-accent">{{ $entry->description }}</a>@else<span class="text-slate-700">{{ $entry->description }}</span>@endif
                            <span class="block text-xs text-slate-400">{{ $entry->user?->name ?? 'System' }} · {{ $entry->created_at->diffForHumans() }}</span>
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">Changes made in this console will be listed here.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5">
            <h2 class="font-semibold text-navy-900">Website</h2>
            <p class="mt-1 text-sm text-slate-500">Edit what visitors see.</p>
            <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                @foreach([
                    ['Pages', route('platform.pages.index')],
                    ['Publications', route('platform.publications.index')],
                    ['FAQs', route('platform.faqs.index')],
                    ['Legal pages', route('platform.legal.index')],
                    ['Enquiries', route('platform.inquiries.index')],
                    ['Site settings', route('platform.settings.edit')],
                ] as [$label, $url])
                    <a href="{{ $url }}" class="rounded-lg border border-slate-200 px-3 py-2.5 font-semibold text-navy-900 hover:border-accent hover:text-accent transition">{{ $label }}</a>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-400">Announcement bar is {{ cms('site.announcement_enabled') === '1' ? 'on' : 'off' }}.</p>
        </section>
    </div>
@endsection
