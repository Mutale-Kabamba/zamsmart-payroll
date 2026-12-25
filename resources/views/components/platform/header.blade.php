@props(['eyebrow', 'title', 'accent' => null, 'back' => null, 'backLabel' => 'Back'])
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if($back)
            <a href="{{ $back }}" class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-accent">← {{ $backLabel }}</a>
        @endif
        <p class="flex items-center gap-2.5 text-xs font-semibold uppercase tracking-[0.2em] text-accent"><span class="h-2.5 w-2.5 bg-accent"></span> {{ $eyebrow }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-navy-900">{{ $title }} @if($accent)<span class="font-light text-accent">{{ $accent }}</span>@endif</h1>
        @if(trim($slot) !== '')<p class="mt-1.5 max-w-3xl text-slate-500">{{ $slot }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</div>
