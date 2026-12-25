@extends('layouts.platform')
@section('title', $page['label'].' — Pages')

@section('content')
    <x-platform.header eyebrow="Pages" :title="$page['label']" :back="route('platform.pages.index')" back-label="All pages">
        {{ $page['description'] }}
        <x-slot:actions>
            <a href="{{ route($page['route']) }}" target="_blank" class="btn btn-ghost">View page ↗</a>
            <button type="submit" form="page-form" class="btn btn-primary">Save changes</button>
        </x-slot:actions>
    </x-platform.header>

    <div class="mt-8 grid gap-6 lg:grid-cols-[220px_1fr] items-start">
        <nav class="hidden lg:block sticky top-6 space-y-1 text-sm">
            <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-widest text-slate-400">Sections</p>
            @foreach(array_keys($page['groups']) as $group)
                <a href="#{{ \Illuminate\Support\Str::slug($group) }}" class="block rounded-lg px-3 py-1.5 text-slate-600 hover:bg-white hover:text-navy-900">{{ $group }}</a>
            @endforeach
        </nav>

        <div>
            <form id="page-form" method="POST" action="{{ route('platform.pages.update', $slug) }}" class="space-y-6">
                @csrf
                @method('PUT')
                @foreach($page['groups'] as $group => $fields)
                    <section id="{{ \Illuminate\Support\Str::slug($group) }}" class="card scroll-mt-6 p-6">
                        <h2 class="text-lg font-semibold text-navy-900">{{ $group }}</h2>
                        <div class="mt-5 grid gap-5 md:grid-cols-2">
                            @foreach($fields as $field)
                                <div class="{{ in_array($field['type'], ['textarea', 'richtext'], true) ? 'md:col-span-2' : '' }}">
                                    @include('platform.cms._field', ['field' => $field, 'form' => 'page-form'])
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">Changes go live as soon as you save. Empty fields show the original text.</p>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>

            <form method="POST" action="{{ route('platform.pages.reset', $slug) }}" class="mt-6 border-t border-slate-200 pt-6"
                  onsubmit="return confirm('Put every field on this page back to the original text?')">
                @csrf
                <button class="btn btn-danger">Reset page to original text</button>
            </form>
        </div>
    </div>
@endsection
