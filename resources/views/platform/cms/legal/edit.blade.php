@extends('layouts.platform')
@section('title', $doc['label'].' — Legal pages')

@section('content')
    <x-platform.header eyebrow="Legal pages" :title="$doc['label']" :back="route('platform.legal.index')" back-label="All legal pages">
        @if($usingBuiltIn) The editor shows the current text from the website. Saving publishes your version. @else You're editing your saved version. @endif
        <x-slot:actions>
            <a href="{{ route($doc['route']) }}" target="_blank" class="btn btn-ghost">View page ↗</a>
            <button type="submit" form="legal-form" class="btn btn-primary">Save &amp; publish</button>
        </x-slot:actions>
    </x-platform.header>

    <form id="legal-form" method="POST" action="{{ route('platform.legal.update', $key) }}" class="mt-8 grid gap-6 lg:grid-cols-[1fr_300px] items-start">
        @csrf
        @method('PUT')
        <section class="card p-6">
            <label class="mb-1.5 block text-sm font-semibold text-navy-900">Document</label>
            @include('platform.partials.rich-editor', ['name' => 'body', 'value' => old('body', $values['body']), 'form' => 'legal-form', 'id' => 'legal-body', 'minHeight' => '32rem'])
            @error('body')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </section>

        <aside class="space-y-6 lg:sticky lg:top-6">
            <section class="card p-5 space-y-4">
                <div>
                    <label for="title" class="mb-1 block text-sm font-semibold text-navy-900">Headline</label>
                    <input id="title" name="title" value="{{ old('title', $values['title']) }}" required class="field text-sm">
                </div>
                <div>
                    <label for="subtitle" class="mb-1 block text-sm font-semibold text-navy-900">Headline — second line</label>
                    <input id="subtitle" name="subtitle" value="{{ old('subtitle', $values['subtitle']) }}" class="field text-sm">
                </div>
                <div>
                    <label for="intro" class="mb-1 block text-sm font-semibold text-navy-900">Introduction</label>
                    <textarea id="intro" name="intro" rows="3" class="field text-sm">{{ old('intro', $values['intro']) }}</textarea>
                </div>
                <div>
                    <label for="effective" class="mb-1 block text-sm font-semibold text-navy-900">Effective date</label>
                    <input id="effective" name="effective" value="{{ old('effective', $values['effective']) }}" placeholder="e.g. January 2027" class="field text-sm">
                    <p class="mt-1 text-xs text-slate-500">Shown in the page sidebar. Update it when the terms change.</p>
                </div>
                <button type="submit" class="btn btn-primary w-full">Save &amp; publish</button>
            </section>
            @unless($usingBuiltIn)
                <button type="submit" form="legal-reset" class="btn btn-danger w-full">Restore original text</button>
            @endunless
        </aside>
    </form>

    <form id="legal-reset" method="POST" action="{{ route('platform.legal.reset', $key) }}" onsubmit="return confirm('Replace your version with the original built-in text?')">
        @csrf
    </form>
@endsection
