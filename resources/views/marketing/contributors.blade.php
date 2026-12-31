@extends('layouts.marketing')
@section('title', 'Contributors & Partners — ZamSmart Payroll')
@section('description', 'Meet the HR, finance, tax, engineering, and management contributors who help shape and verify ZamSmart Payroll for Zambian businesses.')

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Community & Credits',
        'title' => 'Contributors',
        'subtitle' => '& Partners',
        'intro' => 'ZamSmart Payroll is built and refined with practical insights from Zambian HR leaders, finance professionals, accountants, tax practitioners, and technologists.',
    ])

<section class="py-14 lg:py-20 bg-slate-50" x-data="{ filter: 'all' }">
    <div class="max-w-7xl mx-auto px-6 lg:px-12">
        @if($presentCategories->count() > 1)
            <div class="mb-10 flex flex-wrap gap-2 justify-center md:justify-start">
                <button type="button" @click="filter = 'all'"
                        :class="filter === 'all' ? 'bg-navy-950 text-white border-navy-950' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                        class="px-4 py-2 text-xs font-semibold uppercase tracking-wider border transition">
                    All ({{ $contributors->count() }})
                </button>
                @foreach($presentCategories as $catKey => $catLabel)
                    <button type="button" @click="filter = '{{ $catKey }}'"
                            :class="filter === '{{ $catKey }}' ? 'bg-navy-950 text-white border-navy-950' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                            class="px-4 py-2 text-xs font-semibold uppercase tracking-wider border transition">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse($contributors as $c)
                <article x-show="filter === 'all' || filter === '{{ $c->category }}'"
                         x-transition
                         class="flex flex-col rounded-3xl bg-slate-100/90 p-2 shadow-sm ring-1 ring-slate-200/80 hover:shadow-lg transition">
                    {{-- Soft ZamSmart Navy -> Accent gradient cover banner --}}
                    <div class="relative h-28 rounded-2xl overflow-hidden bg-gradient-to-br from-navy-950 via-[#0d3b7d] to-accent">
                        <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/15 blur-xl"></div>
                        <div class="pointer-events-none absolute left-1/3 bottom-0 h-20 w-40 rounded-full bg-accent/30 blur-lg"></div>
                    </div>

                    {{-- Inner crisp white card --}}
                    <div class="relative -mt-3 flex-1 flex flex-col rounded-2xl bg-white px-5 pb-5 pt-3 shadow-sm">
                        {{-- Overlapping circular avatar + top-right category chip --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="-mt-14 shrink-0">
                                @if($avatar = $c->avatarUrl())
                                    <img src="{{ $avatar }}" alt="{{ $c->name }}" class="h-20 w-20 rounded-full object-cover ring-4 ring-white bg-white shadow-md">
                                @else
                                    <div class="h-20 w-20 rounded-full bg-navy-950 text-white flex items-center justify-center font-bold text-xl ring-4 ring-white shadow-md">
                                        {{ $c->initials() }}
                                    </div>
                                @endif
                            </div>
                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-600 shadow-xs">
                                {{ $c->categoryLabel() }}
                            </span>
                        </div>

                        {{-- Name + verified checkmark + Title | Org + Social icon links --}}
                        <div class="mt-3">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h2 class="text-lg font-bold text-slate-900 leading-snug">{{ $c->name }}</h2>
                                @if($c->is_featured)
                                    <svg class="h-4 w-4 text-accent shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-label="Featured contributor">
                                        <path d="M12 2l2.4 2.1 3.2-.3 1.2 3 2.9 1.5-.8 3.1 1.6 2.8-2.2 2.3.1 3.2-3.1.8-1.6 2.8-3-1.2-3 1.2-1.6-2.8-3.1-.8.1-3.2-2.2-2.3 1.6-2.8-.8-3.1 2.9-1.5 1.2-3 3.2.3L12 2zm-1.1 13.7l5.3-5.3-1.4-1.4-3.9 3.9-1.8-1.8-1.4 1.4 3.2 3.2z"/>
                                    </svg>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">
                                {{ $c->role_title }}@if($c->organization) <span class="text-slate-300 mx-1">|</span> {{ $c->organization }}@endif
                            </p>

                            @php
                                $socialLinks = array_filter([
                                    ['url' => $c->website_url, 'label' => 'Website', 'path' => 'M12 2a10 10 0 100 20 10 10 0 000-20zm7.93 9h-3.09a15.3 15.3 0 00-1.38-5.04A8.03 8.03 0 0119.93 11zM12 4.04c.83 1.2 1.87 3.5 2.19 6.96H9.81C10.13 7.54 11.17 5.24 12 4.04zM4.07 13h3.09a15.3 15.3 0 001.38 5.04A8.03 8.03 0 014.07 13zm3.09-2H4.07a8.03 8.03 0 014.47-5.04A15.3 15.3 0 007.16 11zM12 19.96c-.83-1.2-1.87-3.5-2.19-6.96h4.38c-.32 3.46-1.36 5.76-2.19 6.96zm3.46-1.92A15.3 15.3 0 0016.84 13h3.09a8.03 8.03 0 01-4.47 5.04z'],
                                    ['url' => $c->linkedin_url, 'label' => 'LinkedIn', 'path' => 'M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 110-4.13 2.06 2.06 0 010 4.13zM7.12 20.45H3.56V9h3.56v11.45z'],
                                    ['url' => $c->x_url, 'label' => 'X', 'path' => 'M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23zm-1.16 17.52h1.83L7.08 4.13H5.12l11.96 15.64z'],
                                    ['url' => $c->facebook_url, 'label' => 'Facebook', 'path' => 'M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z'],
                                    ['url' => $c->instagram_url, 'label' => 'Instagram', 'path' => 'M12 2.16c3.2 0 3.58.01 4.85.07 3.25.15 4.77 1.69 4.92 4.92.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.15 3.23-1.66 4.77-4.92 4.92-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-3.26-.15-4.77-1.7-4.92-4.92C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85C2.38 3.92 3.9 2.38 7.15 2.23 8.42 2.17 8.8 2.16 12 2.16zM12 7a5 5 0 100 10 5 5 0 000-10zm0 8.2a3.2 3.2 0 110-6.4 3.2 3.2 0 010 6.4zm5.2-9.6a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4z'],
                                    ['url' => $c->github_url, 'label' => 'GitHub', 'path' => 'M12 .5a12 12 0 00-3.79 23.39c.6.11.82-.26.82-.58v-2.02c-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.34-1.76-1.34-1.76-1.09-.75.08-.73.08-.73 1.2.08 1.84 1.24 1.84 1.24 1.07 1.83 2.8 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.13-.3-.54-1.52.12-3.17 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 016 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.65.25 2.87.12 3.17.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.62-5.48 5.92.43.37.81 1.1.81 2.22v3.29c0 .32.22.7.82.58A12 12 0 0012 .5z'],
                                ], fn ($s) => filled($s['url']));
                            @endphp
                            @if(! empty($socialLinks))
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    @foreach($socialLinks as $s)
                                        <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['label'] }}" title="{{ $s['label'] }}"
                                           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 hover:border-accent hover:bg-accent/10 hover:text-navy-950 transition">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $s['path'] }}"/></svg>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- About / Contribution bio --}}
                        <div class="mt-4 flex-1">
                            <div class="text-xs font-bold text-slate-900 mb-1">Contribution</div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                {{ $c->contribution ?: 'Contributor to ZamSmart Payroll compliance, product quality, and Zambian SME payroll excellence.' }}
                            </p>
                        </div>

                        {{-- Full, non-truncated bottom metadata strip --}}
                        <div class="mt-5 pt-4 border-t border-slate-100 space-y-2 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-400 shrink-0">Role</span>
                                <span class="font-semibold text-slate-900 text-right">{{ $c->role_title }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-400 shrink-0">Organization</span>
                                <span class="font-semibold text-slate-900 text-right">{{ $c->organization ?: 'Independent' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-400 shrink-0">Status</span>
                                <span class="font-bold {{ $c->is_featured ? 'text-accent' : 'text-emerald-600' }}">{{ $c->is_featured ? 'Featured' : 'Verified' }}</span>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-10 text-center text-slate-500 text-sm">
                    Contributor profiles will appear here soon.
                </div>
            @endforelse
        </div>

        <div class="mt-14 bg-navy-950 text-white p-8 lg:p-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div>
                <h2 class="text-2xl font-bold">Want to contribute?</h2>
                <p class="mt-2 text-sm text-white/75 max-w-xl">
                    Whether you're an HR manager, accountant, tax adviser, or developer with insights on Zambian payroll and labour laws, we'd love to collaborate.
                </p>
            </div>
            <a href="{{ route('contact.show') }}" class="shrink-0 inline-block bg-accent hover:bg-sky-400 text-navy-950 font-bold text-sm px-6 py-3 transition">
                Get in Touch &rarr;
            </a>
        </div>
    </div>
</section>
@endsection
