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

                        {{-- Name + verified checkmark + subtitle + action buttons --}}
                        <div class="mt-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <h2 class="text-lg font-bold text-slate-900 truncate">{{ $c->name }}</h2>
                                    @if($c->is_featured)
                                        <svg class="h-4 w-4 text-accent shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-label="Featured contributor">
                                            <path d="M12 2l2.4 2.1 3.2-.3 1.2 3 2.9 1.5-.8 3.1 1.6 2.8-2.2 2.3.1 3.2-3.1.8-1.6 2.8-3-1.2-3 1.2-1.6-2.8-3.1-.8.1-3.2-2.2-2.3 1.6-2.8-.8-3.1 2.9-1.5 1.2-3 3.2.3L12 2zm-1.1 13.7l5.3-5.3-1.4-1.4-3.9 3.9-1.8-1.8-1.4 1.4 3.2 3.2z"/>
                                        </svg>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-400 font-medium truncate">
                                    {{ $c->organization ? '@'.\Illuminate\Support\Str::slug($c->organization, '_') : $c->role_title }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($c->website_url)
                                    <a href="{{ $c->website_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 rounded-lg bg-navy-950 hover:bg-navy-900 text-white px-3 py-1.5 text-xs font-semibold transition">
                                        Visit
                                    </a>
                                @endif
                                @if($c->linkedin_url)
                                    <a href="{{ $c->linkedin_url }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn"
                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-accent hover:text-accent transition">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 110-4.13 2.06 2.06 0 010 4.13zM7.12 20.45H3.56V9h3.56v11.45z"/></svg>
                                    </a>
                                @endif
                                @if($c->github_url)
                                    <a href="{{ $c->github_url }}" target="_blank" rel="noopener noreferrer" aria-label="GitHub"
                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-accent hover:text-accent transition">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 .5a12 12 0 00-3.79 23.39c.6.11.82-.26.82-.58v-2.02c-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.34-1.76-1.34-1.76-1.09-.75.08-.73.08-.73 1.2.08 1.84 1.24 1.84 1.24 1.07 1.83 2.8 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.13-.3-.54-1.52.12-3.17 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 016 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.65.25 2.87.12 3.17.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.62-5.48 5.92.43.37.81 1.1.81 2.22v3.29c0 .32.22.7.82.58A12 12 0 0012 .5z"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- About / Contribution bio --}}
                        <div class="mt-4 flex-1">
                            <div class="text-xs font-bold text-slate-900 mb-1">Contribution</div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                {{ $c->contribution ?: 'Contributor to ZamSmart Payroll compliance, product quality, and Zambian SME payroll excellence.' }}
                            </p>
                        </div>

                        {{-- Clean 3-column bottom metadata strip (ZamSmart fields) --}}
                        <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-3 gap-2 text-left">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $c->role_title }}</div>
                                <div class="text-[11px] text-slate-400">Role</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $c->organization ?: 'Independent' }}</div>
                                <div class="text-[11px] text-slate-400">Org</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold {{ $c->is_featured ? 'text-accent' : 'text-emerald-600' }} truncate">{{ $c->is_featured ? 'Featured' : 'Verified' }}</div>
                                <div class="text-[11px] text-slate-400">Status</div>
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
