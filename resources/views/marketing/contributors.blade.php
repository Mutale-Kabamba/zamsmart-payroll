@extends('layouts.marketing')
@section('title', 'Contributors & Partners — ZamSmart Payroll')
@section('description', 'Meet the HR, finance, tax, engineering, and management contributors who help shape and verify ZamSmart Payroll for Zambian businesses.')

@section('content')
@include('partials.marketing.nav')

<section class="relative overflow-hidden bg-navy-950 text-white pt-28 pb-16 lg:pt-32 lg:pb-20">
    <div class="pointer-events-none absolute right-0 top-0 h-full w-1/3 bg-gradient-to-b from-accent/15 to-transparent clip-shard-b"></div>
    <div class="relative max-w-7xl mx-auto px-6 lg:px-12">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-accent">Community &amp; Credits</p>
        <h1 class="mt-3 text-4xl lg:text-5xl font-bold tracking-tight">Contributors &amp; Partners</h1>
        <p class="mt-4 max-w-2xl text-base lg:text-lg text-white/75 leading-relaxed">
            ZamSmart Payroll is built and refined with practical insights from Zambian HR leaders, finance professionals, accountants, tax practitioners, and technologists.
        </p>
    </div>
</section>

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

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse($contributors as $c)
                <article x-show="filter === 'all' || filter === '{{ $c->category }}'"
                         x-transition
                         class="flex flex-col bg-white border border-slate-200 p-6 shadow-sm hover:shadow-md transition {{ $c->is_featured ? 'border-t-4 border-t-accent' : '' }}">
                    <div class="flex items-start gap-4">
                        @if($avatar = $c->avatarUrl())
                            <img src="{{ $avatar }}" alt="{{ $c->name }}" class="h-14 w-14 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="h-14 w-14 rounded-full bg-navy-950 text-white flex items-center justify-center font-bold text-base shrink-0">
                                {{ $c->initials() }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-lg font-bold text-slate-900 leading-snug">{{ $c->name }}</h2>
                                @if($c->is_featured)
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-accent/15 text-navy-950">Featured</span>
                                @endif
                            </div>
                            <p class="text-sm font-semibold text-accent">{{ $c->role_title }}</p>
                            @if($c->organization)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $c->organization }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4">
                        <span class="inline-block px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-600">
                            {{ $c->categoryLabel() }}
                        </span>
                    </div>

                    @if($c->contribution)
                        <p class="mt-3 text-sm text-slate-600 leading-relaxed flex-1">{{ $c->contribution }}</p>
                    @endif

                    @if($c->website_url || $c->linkedin_url || $c->github_url)
                        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap gap-3 text-xs font-semibold text-navy-950">
                            @if($c->website_url)
                                <a href="{{ $c->website_url }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent transition">Website &rarr;</a>
                            @endif
                            @if($c->linkedin_url)
                                <a href="{{ $c->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent transition">LinkedIn &rarr;</a>
                            @endif
                            @if($c->github_url)
                                <a href="{{ $c->github_url }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent transition">GitHub &rarr;</a>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white border border-slate-200 p-10 text-center text-slate-500 text-sm">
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
