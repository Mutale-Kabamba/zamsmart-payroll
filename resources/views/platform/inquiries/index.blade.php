@extends('layouts.platform')
@section('title', 'Enquiries')

@section('content')
    <x-platform.header eyebrow="Website" title="Enquiries" accent="inbox.">
        Messages sent through the contact page. Open one to reply by email, add notes or close it.
    </x-platform.header>

    <div class="mt-8 flex flex-col gap-4 border-b border-slate-200 md:flex-row md:items-center md:justify-between">
        <nav class="flex gap-6 overflow-x-auto text-sm font-semibold">
            @foreach([null => 'Inbox'] + \App\Models\Inquiry::STATUSES as $key => $label)
                @php($n = $key ? ($counts[$key] ?? 0) : $counts->except('closed')->sum())
                <a href="{{ route('platform.inquiries.index', array_filter(['status' => $key, 'q' => $search ?: null, 'topic' => $topic])) }}"
                   class="whitespace-nowrap border-b-2 pb-3 {{ $status === $key ? 'border-accent text-navy-900' : 'border-transparent text-slate-500 hover:text-navy-900' }}">
                    {{ $label }} <span class="ml-1 rounded px-1.5 py-0.5 text-[11px] {{ $key === 'new' && $n ? 'bg-accent text-navy-950' : 'bg-slate-100 text-slate-500' }}">{{ $n }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="flex flex-wrap gap-2 pb-3">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <select name="topic" onchange="this.form.submit()" class="field !w-auto py-1.5 text-sm">
                <option value="">All topics</option>
                @foreach(\App\Models\Inquiry::TOPICS as $t)<option @selected($topic === $t)>{{ $t }}</option>@endforeach
            </select>
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name, email, message" class="field !w-60 py-1.5 text-sm">
        </form>
    </div>

    <div class="card mt-6 divide-y divide-slate-100 overflow-hidden">
        @forelse($inquiries as $inquiry)
            <a href="{{ route('platform.inquiries.show', $inquiry) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-slate-50 {{ $inquiry->status === 'new' ? 'bg-accent/[0.04]' : '' }}">
                <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $inquiry->status === 'new' ? 'bg-accent text-navy-950' : 'bg-slate-100 text-slate-500' }} text-sm font-bold">{{ strtoupper(substr($inquiry->name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-semibold text-navy-900 {{ $inquiry->status === 'new' ? '' : 'font-medium' }}">{{ $inquiry->name }}</span>
                        <span class="text-sm text-slate-400">{{ $inquiry->company ?: $inquiry->email }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $inquiry->statusClasses() }}">{{ $inquiry->statusLabel() }}</span>
                    </span>
                    <span class="mt-0.5 block text-sm font-medium text-slate-700">{{ $inquiry->topic }}</span>
                    <span class="block truncate text-sm text-slate-500">{{ $inquiry->message }}</span>
                </span>
                <span class="shrink-0 text-xs text-slate-400" title="{{ $inquiry->created_at }}">{{ $inquiry->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <div class="px-5 py-16 text-center text-slate-500">{{ $search || $topic ? 'No enquiries match your filters.' : 'No enquiries here.' }}</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $inquiries->links() }}</div>
@endsection
