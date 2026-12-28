@props([
    'title' => 'Nothing here yet',
    'description' => null,
    'actionLabel' => null,
    'actionUrl' => null,
])

<div class="bg-white rounded-xl border border-slate-200 px-6 py-12 text-center space-y-3">
    <div class="mx-auto h-10 w-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
        </svg>
    </div>
    <div>
        <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
        @if($description)
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">{{ $description }}</p>
        @endif
    </div>
    @if($actionLabel && $actionUrl)
        <div class="pt-1">
            <a href="{{ $actionUrl }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">
                {{ $actionLabel }}
            </a>
        </div>
    @elseif(trim($slot) !== '')
        <div class="pt-1">{{ $slot }}</div>
    @endif
</div>
