{{--
    Inline message. <x-ui.alert tone="warning" title="Add staff first">Draft payroll needs ...</x-ui.alert>
--}}
@props(['tone' => 'info', 'title' => null])
@php
    $tones = [
        'info' => ['border-sky-200 bg-sky-50 text-sky-900', 'text-sky-600', 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z'],
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-900', 'text-emerald-600', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-900', 'text-amber-600', 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z'],
        'danger' => ['border-rose-200 bg-rose-50 text-rose-900', 'text-rose-600', 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z'],
    ];
    [$box, $iconTone, $path] = $tones[$tone] ?? $tones['info'];
@endphp
<div {{ $attributes->class("flex gap-3 rounded-xl border px-4 py-3 text-sm {$box}") }} @if($tone === 'danger') role="alert" @endif>
    <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $iconTone }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
    <div class="min-w-0 flex-1">
        @if($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div class="{{ $title ? 'mt-0.5 text-[13px] opacity-90' : '' }}">{{ $slot }}</div>
    </div>
</div>
