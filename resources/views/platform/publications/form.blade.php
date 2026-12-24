@extends('layouts.platform')
@section('title', $publication->exists ? 'Edit publication' : 'New publication')

@php
    $type = old('type', $publication->type);
    $status = old('status', $publication->published_at ? 'publish' : 'draft');
    $publishedAt = old('published_at', $publication->published_at?->format('Y-m-d\TH:i'));
    $input = 'w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none';
@endphp

@section('content')
    <a href="{{ route('platform.publications.index') }}" class="text-sm font-semibold text-slate-500 hover:text-accent">← Back to publications</a>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h1 class="text-3xl font-bold text-navy-900">{{ $publication->exists ? 'Edit' : 'New' }} <span class="font-light text-accent">publication.</span></h1>
        @if($publication->exists)
            <span class="px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-600">{{ $publication->statusLabel() }}</span>
            @if($publication->isPublished())
                <a href="{{ route('publications.show', $publication) }}" target="_blank" class="text-sm font-semibold text-accent hover:text-navy-900">View on website ↗</a>
            @endif
        @endif
    </div>

    <form method="POST" enctype="multipart/form-data" x-data="{ type: @js($type), status: @js($status) }"
          action="{{ $publication->exists ? route('platform.publications.update', $publication) : route('platform.publications.store') }}"
          class="mt-8 grid lg:grid-cols-[1fr_320px] gap-6 items-start">
        @csrf
        @if($publication->exists) @method('PUT') @endif

        <div class="space-y-6">
            <section class="bg-white border border-slate-200 p-6 space-y-5">
                <div>
                    <span class="block text-sm font-semibold text-navy-900 mb-1.5">Type *</span>
                    <div class="flex gap-3">
                        @foreach(\App\Models\Publication::TYPES as $value => $label)
                            <label class="flex-1 cursor-pointer border px-4 py-3 text-sm" :class="type === @js($value) ? 'border-accent bg-accent/5 text-navy-900 font-semibold' : 'border-slate-300 text-slate-600'">
                                <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only">
                                {{ $label }}
                                <span class="block text-xs font-normal text-slate-500">{{ $value === 'news' ? 'An article written here, with an optional attachment' : 'A file to download (guide, circular, form), with an optional description' }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('type')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="title" class="block text-sm font-semibold text-navy-900 mb-1.5">Title *</label>
                    <input id="title" name="title" value="{{ old('title', $publication->title) }}" required maxlength="200" class="{{ $input }}">
                    @error('title')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="summary" class="block text-sm font-semibold text-navy-900 mb-1.5">Summary</label>
                    <textarea id="summary" name="summary" rows="2" maxlength="500" class="{{ $input }}" placeholder="One or two sentences shown on the Publications list.">{{ old('summary', $publication->summary) }}</textarea>
                    @error('summary')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="body" class="block text-sm font-semibold text-navy-900 mb-1.5">
                        <span x-text="type === 'news' ? 'Article *' : 'Description'"></span>
                    </label>
                    <textarea id="body" name="body" rows="16" class="{{ $input }} font-mono text-sm leading-relaxed">{{ old('body', $publication->body) }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Formatting: blank line between paragraphs · <code>## Heading</code> · <code>**bold**</code> · <code>- list item</code> · <code>[link text](https://…)</code></p>
                    @error('body')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </section>

            <section class="bg-white border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-navy-900">
                    <span x-text="type === 'document' ? 'Document file *' : 'Attachment (optional)'"></span>
                </h2>
                @if($publication->hasFile())
                    <div class="mt-3 flex flex-wrap items-center gap-3 border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                        <span class="bg-navy-900 px-2 py-0.5 text-xs font-bold text-white">{{ $publication->fileExtension() }}</span>
                        <a href="{{ route('platform.publications.file', $publication) }}" class="font-semibold text-navy-900 hover:text-accent">{{ $publication->original_filename }}</a>
                        <span class="text-slate-500">{{ $publication->fileSizeLabel() }} · {{ number_format($publication->download_count) }} downloads</span>
                    </div>
                    <label x-show="type === 'news'" class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remove_file" value="1" class="border-slate-300"> Remove the attachment
                    </label>
                    <p class="mt-3 text-sm text-slate-600">Upload a new file to replace it:</p>
                @endif
                <input type="file" name="file" accept=".{{ implode(',.', \App\Models\Publication::FILE_MIMES) }}" class="mt-3 block w-full text-sm text-slate-600 file:mr-4 file:border-0 file:bg-navy-900 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-navy-700">
                <p class="mt-1 text-xs text-slate-500">PDF, Word, Excel, PowerPoint, CSV or image · max 20 MB</p>
                @error('file')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </section>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-6">
            <section class="bg-white border border-slate-200 p-6 space-y-5">
                <div>
                    <span class="block text-sm font-semibold text-navy-900 mb-1.5">Visibility</span>
                    <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="status" value="draft" x-model="status"> Draft — not on the website</label>
                    <label class="mt-2 flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="status" value="publish" x-model="status"> Publish</label>
                    <div x-show="status === 'publish'" x-cloak class="mt-3">
                        <label for="published_at" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Publish date (optional)</label>
                        <input id="published_at" type="datetime-local" name="published_at" value="{{ $publishedAt }}" class="{{ $input }} text-sm">
                        <p class="mt-1 text-xs text-slate-500">Leave empty to publish now. A future date schedules it.</p>
                    </div>
                    @error('status')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('published_at')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="category" class="block text-sm font-semibold text-navy-900 mb-1.5">Category *</label>
                    <select id="category" name="category" class="{{ $input }}">
                        @foreach(\App\Models\Publication::CATEGORIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $publication->category) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_featured" value="1" class="mt-1 border-slate-300" @checked(old('is_featured', $publication->is_featured))>
                    <span>Feature at the top of the Publications page <span class="block text-xs text-slate-500">The newest featured item is shown large.</span></span>
                </label>

                <button type="submit" class="w-full bg-accent py-3 font-semibold text-white hover:bg-accent-light transition">{{ $publication->exists ? 'Save changes' : 'Save' }}</button>
            </section>

            @if($publication->exists)
                <button type="submit" form="delete-publication" class="w-full border border-rose-300 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">Delete publication</button>
            @endif
        </aside>
    </form>

    @if($publication->exists)
        <form id="delete-publication" method="POST" action="{{ route('platform.publications.destroy', $publication) }}" onsubmit="return confirm('Delete this publication and its file? This cannot be undone.')">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
