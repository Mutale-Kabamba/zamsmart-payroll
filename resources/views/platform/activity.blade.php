@extends('layouts.platform')
@section('title', 'Activity log')

@section('content')
    <x-platform.header eyebrow="Activity log" title="Who changed" accent="what.">
        Every change made in this console — website content, publications, enquiries and employer decisions.
    </x-platform.header>

    <div class="mt-6 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('platform.activity') }}" class="rounded-full px-3 py-1 font-semibold {{ ! $area ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent' }}">All</a>
        @foreach(\App\Models\ActivityLog::AREAS as $key => $label)
            <a href="{{ route('platform.activity', ['area' => $key]) }}" class="rounded-full px-3 py-1 font-semibold {{ $area === $key ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr><th class="px-4 py-3 font-semibold">When</th><th class="px-4 py-3 font-semibold">Who</th><th class="px-4 py-3 font-semibold">Area</th><th class="px-4 py-3 font-semibold">What</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($entries as $entry)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500" title="{{ $entry->created_at }}">{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $entry->user?->name ?? 'System' }}</td>
                        <td class="px-4 py-3"><span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $entry->areaLabel() }}</span></td>
                        <td class="px-4 py-3">@if($entry->url)<a href="{{ $entry->url }}" class="text-navy-900 hover:text-accent">{{ $entry->description }}</a>@else{{ $entry->description }}@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-12 text-center text-slate-500">No activity recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
@endsection
