@extends('layouts.marketing')

@section('title', 'Publications — News & Documents — ZamSmart Payroll')
@section('description', 'ZamSmart Payroll news, Zambian payroll and tax updates, and downloadable guides, circulars and forms for employers.')

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Publications',
        'title' => 'Publications',
        'subtitle' => 'News & Documents',
        'intro' => 'Payroll and tax updates for Zambian employers, ZamSmart product news, and guides, circulars and forms to download.',
    ])

    <section class="bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <nav class="flex gap-2 text-sm font-semibold" aria-label="Publication type">
                @foreach([null => 'All', 'news' => 'News', 'document' => 'Documents'] as $value => $label)
                    <a href="{{ route('publications.index', array_filter(['type' => $value ?: null, 'category' => $category, 'q' => $search ?: null])) }}"
                       @if($type === ($value ?: null)) aria-current="page" @endif
                       class="px-5 py-2 border transition {{ $type === ($value ?: null) ? 'border-navy-900 bg-navy-900 text-white' : 'border-slate-300 bg-white text-slate-600 hover:border-accent hover:text-accent' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('publications.index') }}" class="flex flex-col sm:flex-row gap-2">
                @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
                <select name="category" onchange="this.form.submit()" aria-label="Category"
                        class="border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-accent focus:outline-none">
                    <option value="">All categories</option>
                    @foreach(\App\Models\Publication::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="flex">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Search publications" aria-label="Search publications"
                           class="w-full sm:w-64 border border-slate-300 bg-white px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    <button class="bg-accent px-4 text-sm font-semibold text-white hover:bg-accent-light transition">Search</button>
                </div>
            </form>
        </div>
    </section>

    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16">
            @if($featured)
                <article class="relative mb-14 overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white">
                    <div class="pointer-events-none absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-accent/30 to-transparent clip-shard-b"></div>
                    <div class="relative grid lg:grid-cols-[1.4fr_1fr] gap-8 p-8 lg:p-12">
                        <div>
                            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Featured {{ strtolower($featured->typeLabel()) }} · {{ $featured->categoryLabel() }}</p>
                            <h2 class="mt-4 text-3xl lg:text-4xl font-bold leading-tight"><a href="{{ route('publications.show', $featured) }}" class="hover:text-accent-light transition">{{ $featured->title }}</a></h2>
                            <p class="mt-4 text-lg text-white/80 leading-relaxed">{{ $featured->excerpt(240) }}</p>
                        </div>
                        <div class="flex flex-col justify-end gap-4 lg:items-end">
                            <p class="text-white/60">{{ $featured->published_at->format('j F Y') }}</p>
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ route('publications.show', $featured) }}" class="border-2 border-accent px-6 py-2.5 font-semibold text-accent hover:bg-accent hover:text-white transition">Read more</a>
                                @if($featured->hasFile())
                                    <a href="{{ route('publications.download', $featured) }}" class="bg-accent px-6 py-2.5 font-semibold text-white hover:bg-accent-light transition">Download {{ $featured->fileExtension() }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @endif

            @if($publications->isEmpty())
                <div class="border border-dashed border-slate-300 px-6 py-20 text-center">
                    <p class="text-2xl font-bold text-navy-900">Nothing here <span class="font-light text-accent">yet.</span></p>
                    <p class="mt-2 text-slate-600">
                        @if($type || $category || $search)
                            No publications match your filters. <a href="{{ route('publications.index') }}" class="font-semibold text-accent hover:text-navy-900">Show everything</a>
                        @else
                            {{ $featured ? 'More news and documents are on the way.' : 'News and documents will appear here soon.' }}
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
        </div>
    </section>

    @include('partials.marketing.cta', ['ctaTitle' => 'Payroll that keeps up', 'ctaSubtitle' => 'with every change.', 'ctaSecondaryUrl' => route('compliance'), 'ctaSecondaryLabel' => 'Compliance'])
@endsection
