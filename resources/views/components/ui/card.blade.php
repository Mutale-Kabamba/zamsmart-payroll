{{--
    White surface. Optional header with title, subtitle and an actions slot.

    <x-ui.card title="Recent payroll runs">
        <x-slot:actions><a href="...">View all</a></x-slot:actions>
        ...
    </x-ui.card>
--}}
@props(['title' => null, 'subtitle' => null, 'padding' => true, 'headingLevel' => 2])
<section {{ $attributes->class('rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]') }}>
    @if($title || isset($actions))
        <header class="flex flex-wrap items-start justify-between gap-3 {{ $padding ? 'px-5 pt-5 sm:px-6' : 'px-5 py-4 border-b border-slate-100' }}">
            <div class="min-w-0">
                @if($title)
                    <h{{ $headingLevel }} class="text-base font-bold text-slate-900">{{ $title }}</h{{ $headingLevel }}>
                @endif
                @if($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div class="{{ $padding ? 'p-5 sm:p-6'.($title || isset($actions) ? ' pt-4 sm:pt-4' : '') : '' }}">
        {{ $slot }}
    </div>
</section>
