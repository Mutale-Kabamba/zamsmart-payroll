{{-- One publication tile. Expects: $publication --}}
<article class="group flex flex-col bg-white border border-slate-200 hover:border-accent transition">
    <div class="h-1.5 {{ $publication->isDocument() ? 'bg-navy-900' : 'bg-accent' }}"></div>
    <div class="flex flex-1 flex-col p-6">
        <div class="flex items-center gap-3 text-xs font-semibold uppercase tracking-widest">
            <span class="{{ $publication->isDocument() ? 'text-navy-700' : 'text-accent' }}">{{ $publication->typeLabel() }}</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-500">{{ $publication->categoryLabel() }}</span>
        </div>
        <h3 class="mt-3 text-xl font-bold leading-snug text-navy-900 group-hover:text-accent transition">
            <a href="{{ route('publications.show', $publication) }}">{{ $publication->title }}</a>
        </h3>
        <p class="mt-3 flex-1 text-slate-600 leading-relaxed">{{ $publication->excerpt() }}</p>
        <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-sm">
            <span class="text-slate-500">{{ $publication->published_at->format('j M Y') }}</span>
            @if($publication->isDocument() && $publication->hasFile())
                <a href="{{ route('publications.download', $publication) }}" class="inline-flex items-center gap-2 font-semibold text-navy-900 hover:text-accent">
                    <span class="bg-navy-900 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $publication->fileExtension() }}</span>
                    Download <span class="font-normal text-slate-400">{{ $publication->fileSizeLabel() }}</span>
                </a>
            @else
                <a href="{{ route('publications.show', $publication) }}" class="font-semibold text-accent hover:text-navy-900">Read more →</a>
            @endif
        </div>
    </div>
</article>
