{{-- News article card with cover image (or branded fallback). Expects: $publication --}}
<article class="keep-left group flex flex-col bg-white border border-slate-200 hover:border-accent shadow-sm overflow-hidden transition">
    <a href="{{ route('publications.show', $publication) }}" class="relative block aspect-[16/9] w-full overflow-hidden bg-navy-900">
        @if($publication->hasCoverImage())
            <img src="{{ route('publications.cover', $publication) }}"
                 alt="{{ $publication->title }}"
                 loading="lazy"
                 class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-navy-950/50 via-transparent to-transparent"></div>
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-navy-900 via-navy-800 to-navy-700"></div>
            <div class="pointer-events-none absolute right-0 top-0 h-full w-1/2 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>
            <div class="relative h-full w-full flex flex-col items-center justify-center p-6 text-white/80">
                <span class="inline-flex h-12 w-12 items-center justify-center bg-white/10 border border-white/20 text-accent-light">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                </span>
                <span class="mt-2.5 text-[11px] font-semibold uppercase tracking-widest text-accent-light">{{ $publication->categoryLabel() }}</span>
            </div>
        @endif
        <span class="absolute top-3 left-3 bg-navy-950/85 backdrop-blur-sm px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-accent-light">
            {{ $publication->categoryLabel() }}
        </span>
    </a>

    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <time datetime="{{ $publication->published_at->toDateString() }}">{{ $publication->published_at->format('j M Y') }}</time>
            @if($publication->body)
                <span class="text-slate-300">•</span>
                <span>{{ $publication->readingMinutes() }} min read</span>
            @endif
        </div>
        <h3 class="mt-2.5 text-xl font-bold leading-snug text-navy-900 group-hover:text-accent transition">
            <a href="{{ route('publications.show', $publication) }}">{{ $publication->title }}</a>
        </h3>
        <p class="mt-2.5 flex-1 text-sm text-slate-600 leading-relaxed line-clamp-3">{{ $publication->excerpt(150) }}</p>
        <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-sm">
            <a href="{{ route('publications.show', $publication) }}" class="font-semibold text-navy-900 group-hover:text-accent transition">
                Read article <span aria-hidden="true">→</span>
            </a>
            @if($publication->hasFile())
                <a href="{{ route('publications.download', $publication) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-navy-900">
                    <span class="bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">{{ $publication->fileExtension() }}</span>
                    Attachment
                </a>
            @endif
        </div>
    </div>
</article>
