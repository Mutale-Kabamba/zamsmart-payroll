{{-- Minimal downloadable document row (distinct from News image cards). Expects: $publication --}}
<div class="keep-left group flex flex-col sm:flex-row sm:items-center gap-4 px-5 py-4 bg-white hover:bg-slate-50/80 transition">
    <div class="flex items-center gap-4 flex-1 min-w-0">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-navy-900 text-[10px] font-bold uppercase tracking-wider text-accent-light">
            {{ $publication->fileExtension() ?: 'DOC' }}
        </span>
        <div class="min-w-0 flex-1">
            <a href="{{ route('publications.show', $publication) }}" class="block font-semibold text-navy-900 group-hover:text-accent transition truncate">
                {{ $publication->title }}
            </a>
            <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                <span class="font-medium text-slate-600">{{ $publication->categoryLabel() }}</span>
                <span class="text-slate-300">·</span>
                <time datetime="{{ $publication->published_at->toDateString() }}">{{ $publication->published_at->format('j M Y') }}</time>
                @if($publication->fileSizeLabel())
                    <span class="text-slate-300">·</span>
                    <span class="tabular-nums">{{ $publication->fileSizeLabel() }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 shrink-0 sm:ml-4">
        <a href="{{ route('publications.show', $publication) }}" class="text-xs font-semibold text-slate-500 hover:text-navy-900 transition">
            Details
        </a>
        @if($publication->hasFile())
            <a href="{{ route('publications.download', $publication) }}"
               class="inline-flex items-center gap-1.5 border border-navy-900 bg-navy-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-accent hover:border-accent transition">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                </svg>
                <span>Download</span>
            </a>
        @endif
    </div>
</div>
