@extends('layouts.marketing')

@section('title', cms('publications.meta_title'))
@section('description', cms('publications.meta_description'))

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Publications',
        'title' => cms('publications.hero_title'),
        'subtitle' => cms('publications.hero_subtitle'),
        'intro' => cms('publications.hero_intro'),
    ])

    <section class="bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <nav class="flex flex-wrap gap-2 text-sm font-semibold" aria-label="Publication type">
                @foreach(['all' => 'All', 'news' => 'News', 'document' => 'Documents'] as $value => $label)
                    <a href="{{ route('publications.index', array_filter(['type' => $value === 'all' ? null : $value, 'category' => $category, 'q' => $search ?: null])) }}"
                       @if($type === $value) aria-current="page" @endif
                       class="px-5 py-2 border transition {{ $type === $value ? 'border-navy-900 bg-navy-900 text-white' : 'border-slate-300 bg-white text-slate-600 hover:border-accent hover:text-accent' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('publications.index') }}" class="flex flex-col sm:flex-row gap-2">
                @if($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
                <select name="category" onchange="this.form.submit()" aria-label="Category"
                        class="border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-accent focus:outline-none">
                    <option value="">All categories</option>
                    @foreach(\App\Models\Publication::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="flex">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Search {{ $type === 'document' ? 'documents' : 'news & documents' }}" aria-label="Search publications"
                           class="w-full sm:w-64 border border-slate-300 bg-white px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    <button class="bg-accent px-4 text-sm font-semibold text-white hover:bg-accent-light transition">Search</button>
                </div>
            </form>
        </div>
    </section>

    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16">
            @if($type === 'all')
                @if($featured)
                    <article class="keep-left group relative mb-14 overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white shadow-xl">
                        <div class="pointer-events-none absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-accent/25 to-transparent clip-shard-b"></div>
                        <div class="relative grid {{ $featured->hasCoverImage() ? 'lg:grid-cols-[1.15fr_1fr]' : 'lg:grid-cols-[1.4fr_1fr]' }} items-stretch">
                            <div class="p-8 lg:p-12 flex flex-col justify-between gap-6">
                                <div>
                                    <p class="flex items-center gap-3 text-xs sm:text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Featured news · {{ $featured->categoryLabel() }}</p>
                                    <h2 class="mt-4 text-3xl lg:text-4xl font-bold leading-tight"><a href="{{ route('publications.show', $featured) }}" class="hover:text-accent-light transition">{{ $featured->title }}</a></h2>
                                    <p class="mt-4 text-base lg:text-lg text-white/80 leading-relaxed">{{ $featured->excerpt(220) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-4">
                                    <a href="{{ route('publications.show', $featured) }}" class="bg-accent px-6 py-2.5 font-semibold text-white hover:bg-accent-light transition">Read article →</a>
                                    <span class="text-sm text-white/60">{{ $featured->published_at->format('j F Y') }}</span>
                                </div>
                            </div>
                            @if($featured->hasCoverImage())
                                <a href="{{ route('publications.show', $featured) }}" class="relative block min-h-[240px] overflow-hidden bg-navy-950">
                                    <img src="{{ route('publications.cover', $featured) }}" alt="{{ $featured->title }}"
                                         class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                </a>
                            @else
                                <div class="hidden lg:flex items-center justify-end p-12">
                                    <div class="border border-white/20 bg-white/10 px-6 py-5 text-right backdrop-blur-sm">
                                        <p class="text-xs uppercase tracking-widest text-accent-light">Published</p>
                                        <p class="mt-1 text-2xl font-bold">{{ $featured->published_at->format('j M Y') }}</p>
                                        @if($featured->body)
                                            <p class="mt-1 text-xs text-white/70">{{ $featured->readingMinutes() }} min read</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </article>
                @endif

                {{-- Combined view: News cards + Minimal Documents list --}}
                @if($news->isEmpty() && $documents->isEmpty() && ! $featured)
                    <div class="border border-dashed border-slate-300 px-6 py-20 text-center">
                        <p class="text-2xl font-bold text-navy-900">Nothing here <span class="font-light text-accent">yet.</span></p>
                        <p class="mt-2 text-slate-600">
                            @if($category || $search)
                                No publications match your filters. <a href="{{ route('publications.index') }}" class="font-semibold text-accent hover:text-navy-900">Show everything</a>
                            @else
                                News and documents will appear here soon.
                            @endif
                        </p>
                    </div>
                @else
                <div>
                    <div class="flex items-end justify-between gap-4 mb-6">
                        <div>
                            <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-widest text-accent"><span class="h-2.5 w-2.5 bg-accent"></span> Latest Updates</p>
                            <h2 class="mt-2 text-3xl font-bold text-navy-900">News</h2>
                        </div>
                        <a href="{{ route('publications.index', ['type' => 'news']) }}" class="text-sm font-semibold text-accent hover:text-navy-900">View all news →</a>
                    </div>
                    @if($news->isEmpty())
                        <p class="border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No news articles match your filters.</p>
                    @else
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($news as $publication)
                                @include('marketing.publications._card')
                            @endforeach
                        </div>
                        <div class="mt-6">{{ $news->links() }}</div>
                    @endif
                </div>

                <div class="mt-16 pt-12 border-t border-slate-200">
                    <div class="flex items-end justify-between gap-4 mb-6">
                        <div>
                            <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-widest text-slate-500"><span class="h-2.5 w-2.5 bg-navy-900"></span> Downloads</p>
                            <h2 class="mt-2 text-3xl font-bold text-navy-900">Documents</h2>
                        </div>
                        <a href="{{ route('publications.index', ['type' => 'document']) }}" class="text-sm font-semibold text-navy-900 hover:text-accent">View all documents →</a>
                    </div>
                    @if($documents->isEmpty())
                        <p class="border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No documents match your filters.</p>
                    @else
                        <div class="border border-slate-200 divide-y divide-slate-200">
                            @foreach($documents as $publication)
                                @include('marketing.publications._document-row')
                            @endforeach
                        </div>
                        <div class="mt-6">{{ $documents->links() }}</div>
                    @endif
                </div>
                @endif

            @elseif($type === 'document')
                {{-- Minimal Documents List --}}
                @if($publications->isEmpty())
                    <div class="border border-dashed border-slate-300 px-6 py-20 text-center">
                        <p class="text-2xl font-bold text-navy-900">No documents <span class="font-light text-accent">yet.</span></p>
                        <p class="mt-2 text-slate-600">
                            @if($category || $search)
                                No documents match your filters. <a href="{{ route('publications.index', ['type' => 'document']) }}" class="font-semibold text-accent hover:text-navy-900">Clear filters</a>
                            @else
                                Downloadable guides, circulars, and templates will appear here soon.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="mb-5 flex items-center justify-between text-xs text-slate-500">
                        <span class="font-semibold uppercase tracking-widest">Downloadable Library</span>
                        <span class="tabular-nums">{{ $publications->total() }} {{ Str::plural('document', $publications->total()) }}</span>
                    </div>
                    <div class="border border-slate-200 divide-y divide-slate-200">
                        @foreach($publications as $publication)
                            @include('marketing.publications._document-row')
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $publications->links() }}</div>
                @endif

            @else
                {{-- Default: News Image Cards Grid --}}
                @if($featured)
                    <article class="keep-left group relative mb-14 overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white shadow-xl">
                        <div class="pointer-events-none absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-accent/25 to-transparent clip-shard-b"></div>
                        <div class="relative grid {{ $featured->hasCoverImage() ? 'lg:grid-cols-[1.15fr_1fr]' : 'lg:grid-cols-[1.4fr_1fr]' }} items-stretch">
                            <div class="p-8 lg:p-12 flex flex-col justify-between gap-6">
                                <div>
                                    <p class="flex items-center gap-3 text-xs sm:text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Featured news · {{ $featured->categoryLabel() }}</p>
                                    <h2 class="mt-4 text-3xl lg:text-4xl font-bold leading-tight"><a href="{{ route('publications.show', $featured) }}" class="hover:text-accent-light transition">{{ $featured->title }}</a></h2>
                                    <p class="mt-4 text-base lg:text-lg text-white/80 leading-relaxed">{{ $featured->excerpt(220) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-4">
                                    <a href="{{ route('publications.show', $featured) }}" class="bg-accent px-6 py-2.5 font-semibold text-white hover:bg-accent-light transition">Read article →</a>
                                    <span class="text-sm text-white/60">{{ $featured->published_at->format('j F Y') }}</span>
                                </div>
                            </div>
                            @if($featured->hasCoverImage())
                                <a href="{{ route('publications.show', $featured) }}" class="relative block min-h-[240px] overflow-hidden bg-navy-950">
                                    <img src="{{ route('publications.cover', $featured) }}" alt="{{ $featured->title }}"
                                         class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
                                </a>
                            @else
                                <div class="hidden lg:flex items-center justify-end p-12">
                                    <div class="border border-white/20 bg-white/10 px-6 py-5 text-right backdrop-blur-sm">
                                        <p class="text-xs uppercase tracking-widest text-accent-light">Published</p>
                                        <p class="mt-1 text-2xl font-bold">{{ $featured->published_at->format('j M Y') }}</p>
                                        @if($featured->body)
                                            <p class="mt-1 text-xs text-white/70">{{ $featured->readingMinutes() }} min read</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </article>
                @endif

                @if($publications->isEmpty())
                    <div class="border border-dashed border-slate-300 px-6 py-20 text-center">
                        <p class="text-2xl font-bold text-navy-900">No news <span class="font-light text-accent">yet.</span></p>
                        <p class="mt-2 text-slate-600">
                            @if($category || $search)
                                No publications match your filters. <a href="{{ route('publications.index') }}" class="font-semibold text-accent hover:text-navy-900">Show all news</a>
                            @else
                                {{ $featured ? 'More updates are on the way.' : 'News and statutory updates will appear here soon.' }}
                            @endif
                        </p>
                    </div>
                @else
                    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach($publications as $publication)
                            @include('marketing.publications._card')
                        @endforeach
                    </div>
                    <div class="mt-10">{{ $publications->links() }}</div>
                @endif
            @endif
        </div>
    </section>

    @include('partials.marketing.cta', ['ctaTitle' => 'Payroll that keeps up', 'ctaSubtitle' => 'with every change.', 'ctaSecondaryUrl' => route('compliance'), 'ctaSecondaryLabel' => 'Compliance'])
@endsection
