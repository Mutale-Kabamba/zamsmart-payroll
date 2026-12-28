{{--
    ZamSmart button. Renders <a> when href is given, otherwise <button>.

    <x-ui.button>Save</x-ui.button>
    <x-ui.button variant="secondary" href="/employees">Cancel</x-ui.button>
    <x-ui.button variant="danger" confirm="Delete this draft and all its payslips?">Delete draft</x-ui.button>

    confirm*  → opens the branded confirm dialog before the form submits / link opens.
    loading-text → label shown (with a spinner) while the form is submitting.
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'block' => false,
    'confirm' => null,
    'confirmTitle' => null,
    'confirmButton' => null,
    'tone' => null,
    'loadingText' => null,
])
@php
    $variants = [
        'primary' => 'bg-teal-600 text-white shadow-sm hover:bg-teal-700 focus-visible:outline-teal-600',
        'navy' => 'bg-navy text-white shadow-sm hover:bg-navy-800 focus-visible:outline-navy',
        'success' => 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 focus-visible:outline-emerald-600',
        'danger' => 'bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-accent',
        'outline' => 'border border-teal-600 bg-white text-teal-700 hover:bg-teal-50 focus-visible:outline-teal-600',
        'warning' => 'border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 focus-visible:outline-amber-500',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-accent',
        'danger-ghost' => 'text-rose-600 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-rose-600',
    ];
    $sizes = [
        'xs' => 'gap-1 px-2.5 py-1.5 text-xs',
        'sm' => 'gap-1.5 px-3 py-2 text-xs',
        'md' => 'gap-2 px-4 py-2 text-sm',
        'lg' => 'gap-2 px-5 py-2.5 text-sm',
    ];
    $classes = 'inline-flex items-center justify-center whitespace-nowrap rounded-lg font-semibold transition '
        .'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 '
        .'disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($block ? ' w-full' : '');

    $extra = array_filter([
        'data-confirm' => $confirm,
        'data-confirm-title' => $confirm ? $confirmTitle : null,
        'data-confirm-button' => $confirm ? $confirmButton : null,
        'data-confirm-tone' => $confirm ? ($tone ?? (in_array($variant, ['danger', 'danger-ghost'], true) ? 'danger' : null)) : null,
        'data-loading-text' => $loadingText,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes)->merge($extra) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes)->merge($extra) }}>{{ $slot }}</button>
@endif
