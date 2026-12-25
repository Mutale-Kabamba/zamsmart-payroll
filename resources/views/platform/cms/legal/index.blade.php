@extends('layouts.platform')
@section('title', 'Legal pages')

@section('content')
    <x-platform.header eyebrow="Website" title="Legal" accent="pages.">
        Terms, privacy and the other policies linked in the footer. Edit them in the rich text editor.
    </x-platform.header>

    <div class="card mt-8 divide-y divide-slate-100">
        @foreach($documents as $doc)
            <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <a href="{{ route('platform.legal.edit', $doc['key']) }}" class="font-semibold text-navy-900 hover:text-accent">{{ $doc['label'] }}</a>
                    <p class="text-sm text-slate-500">
                        {{ $doc['customised'] ? 'Edited '.$doc['updated_at']->diffForHumans() : 'Original text' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route($doc['route']) }}" target="_blank" class="btn btn-ghost">View ↗</a>
                    <a href="{{ route('platform.legal.edit', $doc['key']) }}" class="btn btn-primary">Edit</a>
                </div>
            </div>
        @endforeach
    </div>
    <p class="mt-4 text-xs text-slate-500">Have legal changes reviewed by qualified counsel before publishing.</p>
@endsection
