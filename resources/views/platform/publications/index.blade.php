@extends('layouts.platform')
@section('title', 'Publications')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Publications</p>
            <h1 class="mt-2 text-3xl font-bold text-navy-900">News &amp; <span class="font-light text-accent">documents.</span></h1>
            <p class="mt-1 text-slate-600">Published items appear on the public <a href="{{ route('publications.index') }}" target="_blank" class="font-semibold text-accent hover:text-navy-900">Publications page ↗</a>.</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('platform.publications.create', ['type' => 'news']) }}" class="bg-accent px-5 py-2.5 font-semibold text-white hover:bg-accent-light transition">+ News post</a>
            <a href="{{ route('platform.publications.create', ['type' => 'document']) }}" class="border border-accent px-5 py-2.5 font-semibold text-accent hover:bg-accent hover:text-white transition">+ Document</a>
        </div>
    </div>

    <div class="mt-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200">
        <nav class="flex gap-6 text-sm font-semibold overflow-x-auto">
            @foreach([null => 'All', 'news' => 'News', 'document' => 'Documents'] as $tab => $label)
                <a href="{{ route('platform.publications.index', ['type' => $tab ?: null, 'q' => $search ?: null]) }}"
                   class="pb-3 border-b-2 whitespace-nowrap {{ $type === ($tab ?: null) ? 'border-accent text-navy-900' : 'border-transparent text-slate-500 hover:text-navy-900' }}">
                    {{ $label }}
                    <span class="ml-1 px-1.5 py-0.5 text-[11px] bg-slate-100 text-slate-500">{{ $tab ? ($counts[$tab] ?? 0) : $counts->sum() }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="pb-3 flex gap-2">
            @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            <input type="search" name="q" value="{{ $search }}" placeholder="Search titles"
                   class="w-64 border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-accent focus:outline-none">
            <button class="border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-600 hover:border-accent hover:text-accent">Search</button>
        </form>
    </div>

    <div class="mt-6 bg-white border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Title</th>
                    <th class="px-4 py-3 font-semibold">Type</th>
                    <th class="px-4 py-3 font-semibold">Category</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Downloads</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($publications as $publication)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('platform.publications.edit', $publication) }}" class="font-semibold text-navy-900 hover:text-accent">{{ $publication->title }}</a>
                            @if($publication->is_featured)<span class="ml-2 bg-accent/15 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-navy-700">Featured</span>@endif
                            @if($publication->hasFile())<div class="text-xs text-slate-400">{{ $publication->fileExtension() }} · {{ $publication->fileSizeLabel() }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $publication->typeLabel() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $publication->categoryLabel() }}</td>
                        <td class="px-4 py-3">
                            @php($s = $publication->statusLabel())
                            <span class="px-2 py-0.5 text-xs font-semibold {{ ['Published' => 'bg-emerald-100 text-emerald-800', 'Scheduled' => 'bg-sky-100 text-sky-800', 'Draft' => 'bg-slate-100 text-slate-600'][$s] }}">{{ $s }}</span>
                            @if($publication->published_at)<div class="mt-1 text-xs text-slate-400">{{ $publication->published_at->format('d M Y, H:i') }}</div>@endif
                        </td>
                        <td class="px-4 py-3 tabular-nums text-slate-600">{{ $publication->hasFile() ? number_format($publication->download_count) : '—' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($publication->isPublished())
                                <a href="{{ route('publications.show', $publication) }}" target="_blank" class="mr-4 font-semibold text-slate-500 hover:text-accent">View ↗</a>
                            @endif
                            <a href="{{ route('platform.publications.edit', $publication) }}" class="font-semibold text-accent hover:text-navy-900">Edit →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No publications{{ $search ? ' matching “'.$search.'”' : ' yet' }}. Add a news post or upload a document to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $publications->links() }}</div>
@endsection
