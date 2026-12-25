@extends('layouts.platform')
@section('title', 'FAQs')

@section('content')
    <x-platform.header eyebrow="Website" title="Frequently asked" accent="questions.">
        Shown at the bottom of the How it Works page, in this order.
        <x-slot:actions>
            <a href="{{ route('how-it-works') }}#faq" target="_blank" class="btn btn-ghost">View on website ↗</a>
        </x-slot:actions>
    </x-platform.header>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_360px] items-start">
        <div class="space-y-3">
            @forelse($faqs as $faq)
                <div class="card" x-data="{ editing: {{ $errors->any() && old('faq_id') == $faq->id ? 'true' : 'false' }} }">
                    <div class="flex items-start gap-3 p-4">
                        <div class="flex flex-col gap-0.5 pt-0.5">
                            <form method="POST" action="{{ route('platform.faqs.move', $faq) }}">@csrf<input type="hidden" name="direction" value="up"><button class="text-slate-400 hover:text-accent disabled:opacity-30" @disabled($loop->first) aria-label="Move up">▲</button></form>
                            <form method="POST" action="{{ route('platform.faqs.move', $faq) }}">@csrf<input type="hidden" name="direction" value="down"><button class="text-slate-400 hover:text-accent disabled:opacity-30" @disabled($loop->last) aria-label="Move down">▼</button></form>
                        </div>
                        <div class="min-w-0 flex-1" x-show="!editing">
                            <p class="font-semibold text-navy-900">{{ $faq->question }}</p>
                            <p class="mt-1 text-sm text-slate-600 whitespace-pre-line">{{ $faq->answer }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2" x-show="!editing">
                            @unless($faq->is_published)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Hidden</span>@endunless
                            <button type="button" @click="editing = true" class="text-sm font-semibold text-accent hover:text-navy-900">Edit</button>
                        </div>
                        <form x-show="editing" x-cloak method="POST" action="{{ route('platform.faqs.update', $faq) }}" class="min-w-0 flex-1 space-y-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="faq_id" value="{{ $faq->id }}">
                            <input name="question" value="{{ old('faq_id') == $faq->id ? old('question') : $faq->question }}" required maxlength="300" class="field text-sm font-semibold">
                            <textarea name="answer" rows="4" required class="field text-sm">{{ old('faq_id') == $faq->id ? old('answer') : $faq->answer }}</textarea>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="is_published" value="1" @checked($faq->is_published) class="rounded border-slate-300"> Show on website</label>
                                <div class="flex gap-2">
                                    <button type="button" @click="editing = false" class="btn btn-ghost">Cancel</button>
                                    <button class="btn btn-primary">Save</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <form x-show="editing" x-cloak method="POST" action="{{ route('platform.faqs.destroy', $faq) }}" class="border-t border-slate-100 px-4 py-2 text-right" onsubmit="return confirm('Delete this question?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-xs font-semibold text-rose-600 hover:text-rose-800">Delete question</button>
                    </form>
                </div>
            @empty
                <div class="card px-6 py-14 text-center text-slate-500">No questions yet. Add the first one →</div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('platform.faqs.store') }}" class="card p-5 space-y-4 lg:sticky lg:top-6">
            @csrf
            <h2 class="font-semibold text-navy-900">Add a question</h2>
            <div>
                <label for="new-question" class="mb-1 block text-sm font-semibold text-navy-900">Question</label>
                <input id="new-question" name="question" value="{{ old('faq_id') ? '' : old('question') }}" required maxlength="300" class="field text-sm">
            </div>
            <div>
                <label for="new-answer" class="mb-1 block text-sm font-semibold text-navy-900">Answer</label>
                <textarea id="new-answer" name="answer" rows="5" required class="field text-sm">{{ old('faq_id') ? '' : old('answer') }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="is_published" value="1" checked class="rounded border-slate-300"> Show on website</label>
            <button class="btn btn-primary w-full">Add question</button>
        </form>
    </div>
@endsection
