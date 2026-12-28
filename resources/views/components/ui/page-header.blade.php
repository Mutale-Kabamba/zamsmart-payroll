{{--
    Same header on every page: optional breadcrumb, title, subtitle, meta badges and primary actions on the right.

    <x-ui.page-header title="Payroll runs" subtitle="..." :crumbs="[['Payroll', route('payroll.index')], ['March 2026']]">
        <x-slot:meta><x-ui.badge status="draft" /></x-slot:meta>
        <x-slot:actions><x-ui.button>New run</x-ui.button></x-slot:actions>
    </x-ui.page-header>
--}}
@props(['title', 'subtitle' => null, 'crumbs' => []])
<div {{ $attributes->class('mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between') }}>
    <div class="min-w-0">
        @if(count($crumbs))
            <nav aria-label="Breadcrumb" class="mb-1.5">
                <ol class="flex flex-wrap items-center gap-1 text-xs text-slate-500">
                    @foreach($crumbs as $i => $crumb)
                        <li class="flex items-center gap-1">
                            @if($i > 0)<svg class="h-3 w-3 text-slate-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>@endif
                            @if(! empty($crumb[1]) && $i < count($crumbs) - 1)
                                <a href="{{ $crumb[1] }}" class="font-medium hover:text-navy-900 hover:underline">{{ $crumb[0] }}</a>
                            @else
                                <span @if($i === count($crumbs) - 1) aria-current="page" @endif class="font-medium text-slate-600">{{ $crumb[0] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            {{ $meta ?? '' }}
        </div>
        @if($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 lg:justify-end">{{ $actions }}</div>
    @endisset
</div>
