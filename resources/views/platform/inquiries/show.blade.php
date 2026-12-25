@extends('layouts.platform')
@section('title', 'Enquiry from '.$inquiry->name)

@section('content')
    <x-platform.header eyebrow="Enquiry" :title="$inquiry->name" :back="route('platform.inquiries.index')" back-label="Inbox">
        {{ $inquiry->topic }} · received {{ $inquiry->created_at->format('j M Y, H:i') }} ({{ $inquiry->created_at->diffForHumans() }})
        <x-slot:actions>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $inquiry->statusClasses() }}">{{ $inquiry->statusLabel() }}</span>
        </x-slot:actions>
    </x-platform.header>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_320px] items-start">
        <div class="space-y-6">
            <section class="card p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Message</p>
                <p class="mt-3 whitespace-pre-line leading-relaxed text-slate-700">{{ $inquiry->message }}</p>
            </section>

            @foreach($inquiry->replies as $reply)
                <section class="card border-l-4 border-l-accent p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                        <span><strong class="text-navy-900">{{ $reply->author?->name ?? 'ZamSmart' }}</strong> replied · {{ $reply->subject }}</span>
                        <span>{{ $reply->created_at->format('j M Y, H:i') }}</span>
                    </div>
                    <p class="mt-3 whitespace-pre-line leading-relaxed text-slate-700">{{ $reply->body }}</p>
                </section>
            @endforeach

            <form method="POST" action="{{ route('platform.inquiries.reply', $inquiry) }}" class="card p-6 space-y-4">
                @csrf
                <h2 class="font-semibold text-navy-900">Reply by email</h2>
                <p class="-mt-2 text-sm text-slate-500">Sent to {{ $inquiry->email }} from {{ config('mail.from.address') }}. Their answer comes back to {{ cms('site.inquiry_email') }}.</p>
                <div>
                    <label for="subject" class="mb-1 block text-sm font-semibold text-navy-900">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject', 'Re: '.$inquiry->topic.' — ZamSmart Payroll') }}" required class="field text-sm">
                </div>
                <div>
                    <label for="body" class="mb-1 block text-sm font-semibold text-navy-900">Message</label>
                    <textarea id="body" name="body" rows="8" required class="field text-sm leading-relaxed" placeholder="Hello {{ strtok($inquiry->name, ' ') }}, thank you for getting in touch…">{{ old('body') }}</textarea>
                    @error('body')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-500">Their original message is quoted under your reply, with your name as the signature.</p>
                </div>
                <div class="flex justify-end"><button class="btn btn-accent">Send reply</button></div>
            </form>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-6">
            <section class="card p-5 text-sm">
                <h2 class="font-semibold text-navy-900">Contact</h2>
                <dl class="mt-3 space-y-2">
                    <div><dt class="text-xs text-slate-400">Email</dt><dd><a href="mailto:{{ $inquiry->email }}" class="font-medium text-navy-900 hover:text-accent break-all">{{ $inquiry->email }}</a></dd></div>
                    @if($inquiry->phone)
                        <div><dt class="text-xs text-slate-400">Phone</dt><dd class="font-medium text-navy-900">{{ $inquiry->phone }}
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $inquiry->phone) }}" target="_blank" class="ml-1 text-xs font-semibold text-accent">WhatsApp ↗</a></dd></div>
                    @endif
                    @if($inquiry->company)<div><dt class="text-xs text-slate-400">Company</dt><dd class="font-medium text-navy-900">{{ $inquiry->company }}</dd></div>@endif
                </dl>
                @if($others->isNotEmpty())
                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Earlier from this sender</p>
                    <ul class="mt-2 space-y-1">
                        @foreach($others as $other)
                            <li><a href="{{ route('platform.inquiries.show', $other) }}" class="text-slate-600 hover:text-accent">{{ $other->topic }} · {{ $other->created_at->format('j M Y') }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <form method="POST" action="{{ route('platform.inquiries.update', $inquiry) }}" class="card p-5 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label for="status" class="mb-1 block text-sm font-semibold text-navy-900">Status</label>
                    <select id="status" name="status" class="field text-sm">
                        @foreach(\App\Models\Inquiry::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($inquiry->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="notes" class="mb-1 block text-sm font-semibold text-navy-900">Internal notes</label>
                    <textarea id="notes" name="notes" rows="5" class="field text-sm" placeholder="Only visible in this console">{{ old('notes', $inquiry->notes) }}</textarea>
                </div>
                <button class="btn btn-primary w-full">Save</button>
            </form>

            <form method="POST" action="{{ route('platform.inquiries.destroy', $inquiry) }}" onsubmit="return confirm('Delete this enquiry and its replies?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger w-full">Delete enquiry</button>
            </form>
        </aside>
    </div>
@endsection
