@extends('layouts.marketing')

@section('title', $publication->title.' — ZamSmart Payroll')
@section('description', $publication->excerpt(155))

@section('content')
    <section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white">
        <div class="pointer-events-none absolute -left-20 top-0 h-72 w-72 bg-white/5 clip-shard-a"></div>
        <div class="pointer-events-none absolute right-[18%] top-0 h-full w-56 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>

        @include('partials.marketing.nav')

        <div class="relative z-10 max-w-4xl mx-auto px-6 lg:px-12 pt-10 pb-20 lg:pt-14">
            <nav class="flex flex-wrap items-center gap-2 text-sm text-white/60" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-accent transition">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('publications.index') }}" class="hover:text-accent transition">Publications</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('publications.index', ['type' => $publication->type]) }}" class="text-accent hover:text-accent-light">{{ $publication->isDocument() ? 'Documents' : 'News' }}</a>
            </nav>
            <p class="mt-8 text-sm font-semibold uppercase tracking-widest text-accent">{{ $publication->categoryLabel() }}</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-bold leading-[1.1] tracking-tight">{{ $publication->title }}</h1>
            @if($publication->summary)
                <p class="mt-5 text-xl font-light text-white/85 leading-relaxed">{{ $publication->summary }}</p>
            @endif
            <p class="mt-6 text-sm text-white/60">
                {{ $publication->published_at->format('j F Y') }}
                @if($publication->body) · {{ $publication->readingMinutes() }} min read @endif
            </p>
        </div>
    </section>

    <section class="bg-white">
        <div class="max-w-4xl mx-auto px-6 lg:px-12 py-16">
            @if($publication->hasFile())
                <div class="mb-12 flex flex-col sm:flex-row sm:items-center gap-5 border border-slate-200 border-l-4 border-l-accent bg-slate-50 p-6">
                    <span class="flex h-16 w-14 shrink-0 items-center justify-center bg-navy-900 text-sm font-bold text-white">{{ $publication->fileExtension() }}</span>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-navy-900 truncate">{{ $publication->original_filename }}</p>
                        <p class="text-sm text-slate-500">{{ $publication->fileExtension() }} · {{ $publication->fileSizeLabel() }}</p>
                    </div>
                    <a href="{{ route('publications.download', $publication) }}" class="bg-accent px-6 py-3 text-center font-semibold text-white hover:bg-accent-light transition">Download</a>
                </div>
            @endif

            @if($publication->body)
                <div class="pub-body text-lg text-slate-700 leading-relaxed">{{ $publication->bodyHtml() }}</div>
            @endif

            <div class="mt-14 border-t border-slate-200 pt-6">
                <a href="{{ route('publications.index') }}" class="font-semibold text-accent hover:text-navy-900">← All publications</a>
            </div>
        </div>
    </section>

    @if($related->isNotEmpty())
        <section class="bg-slate-50 border-t border-slate-200">
            <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16">
                <h2 class="text-3xl font-bold text-navy-900">More <span class="font-light text-accent">publications.</span></h2>
                <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($related as $publication)
                        @include('marketing.publications._card')
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <style>
        .pub-body > * + * { margin-top: 1.25em; }
        .pub-body h2 { font-size: 1.75rem; font-weight: 700; color: #05214f; margin-top: 2em; line-height: 1.25; }
        .pub-body h3 { font-size: 1.35rem; font-weight: 700; color: #05214f; margin-top: 1.75em; }
        .pub-body a { color: #4aa8ff; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
        .pub-body a:hover { color: #05214f; }
        .pub-body strong { color: #05214f; }
        .pub-body ul { list-style: disc; padding-left: 1.5em; }
        .pub-body ol { list-style: decimal; padding-left: 1.5em; }
        .pub-body li + li { margin-top: .4em; }
        .pub-body blockquote { border-left: 4px solid #4aa8ff; background: #f1f6fd; padding: 1em 1.25em; color: #334155; }
        .pub-body code { background: #f1f5f9; padding: .1em .35em; font-size: .9em; }
        .pub-body table { width: 100%; border-collapse: collapse; font-size: .95rem; }
        .pub-body th, .pub-body td { border: 1px solid #e2e8f0; padding: .5em .75em; text-align: left; }
        .pub-body th { background: #f8fafc; color: #05214f; }
        .pub-body hr { border-color: #e2e8f0; }
        .pub-body h4 { font-size: 1.15rem; font-weight: 700; color: #05214f; margin-top: 1.5em; }
        .pub-body u { text-underline-offset: 3px; }
        .pub-body pre { background: #031634; color: #e2e8f0; padding: 1em 1.25em; overflow-x: auto; font-size: .9rem; white-space: pre-wrap; }
        .pub-body .ql-align-center { text-align: center; }
        .pub-body .ql-align-right { text-align: right; }
        .pub-body .ql-align-justify { text-align: justify; }
        .pub-body .ql-size-small { font-size: .8em; }
        .pub-body .ql-size-large { font-size: 1.4em; }
        .pub-body .ql-size-huge { font-size: 2.2em; line-height: 1.2; }
        .pub-body .ql-indent-1 { padding-left: 3em; } .pub-body .ql-indent-2 { padding-left: 6em; }
        .pub-body .ql-indent-3 { padding-left: 9em; } .pub-body .ql-indent-4 { padding-left: 12em; }
        .pub-body .ql-indent-5 { padding-left: 15em; } .pub-body .ql-indent-6 { padding-left: 18em; }
        .pub-body .ql-indent-7 { padding-left: 21em; } .pub-body .ql-indent-8 { padding-left: 24em; }
        .pub-body li.ql-indent-1 { margin-left: 1.5em; padding-left: 0; } .pub-body li.ql-indent-2 { margin-left: 3em; padding-left: 0; }
        .pub-body li.ql-indent-3 { margin-left: 4.5em; padding-left: 0; } .pub-body li.ql-indent-4 { margin-left: 6em; padding-left: 0; }
        .pub-body p:empty, .pub-body p > br:only-child { min-height: 1em; }
    </style>
@endsection
