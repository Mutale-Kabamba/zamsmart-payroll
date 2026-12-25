@extends('layouts.platform')
@section('title', 'Pages')

@section('content')
    <x-platform.header eyebrow="Website" title="Pages" accent="& content.">
        Edit the text on each public page. Anything you leave empty keeps the original wording.
    </x-platform.header>

    <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($pages as $page)
            <a href="{{ route('platform.pages.edit', $page['slug']) }}" class="card group flex flex-col p-5 transition hover:border-accent hover:shadow-lg hover:shadow-navy-950/5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-semibold text-navy-900 group-hover:text-accent transition">{{ $page['label'] }}</h2>
                    @if($page['customised'])
                        <span class="shrink-0 rounded-full bg-accent/15 px-2 py-0.5 text-[11px] font-bold text-navy-700">{{ $page['customised'] }} edited</span>
                    @else
                        <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Original</span>
                    @endif
                </div>
                <p class="mt-2 flex-1 text-sm text-slate-500">{{ $page['description'] }}</p>
                <p class="mt-4 text-xs text-slate-400">{{ $page['field_count'] }} fields · {{ $page['updated_at'] ? 'updated '.$page['updated_at']->diffForHumans() : 'never edited' }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-3 text-sm">
        <a href="{{ route('platform.publications.index') }}" class="card p-4 hover:border-accent"><span class="font-semibold text-navy-900">Publications</span><span class="block text-slate-500">News posts and documents</span></a>
        <a href="{{ route('platform.faqs.index') }}" class="card p-4 hover:border-accent"><span class="font-semibold text-navy-900">FAQs</span><span class="block text-slate-500">Questions on How it Works</span></a>
        <a href="{{ route('platform.legal.index') }}" class="card p-4 hover:border-accent"><span class="font-semibold text-navy-900">Legal pages</span><span class="block text-slate-500">Terms, privacy and policies</span></a>
    </div>
@endsection
