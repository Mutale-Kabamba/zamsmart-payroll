{{--
    KPI tile. <x-ui.stat label="Active employees" :value="42" hint="Est. basic K 120,000.00" href="..." />
--}}
@props(['label', 'value', 'hint' => null, 'tone' => 'slate', 'href' => null, 'linkLabel' => null])
@php
    $valueTone = [
        'slate' => 'text-slate-900', 'teal' => 'text-teal-700', 'amber' => 'text-amber-600',
        'emerald' => 'text-emerald-600', 'rose' => 'text-rose-600', 'navy' => 'text-navy-900',
    ][$tone] ?? 'text-slate-900';
@endphp
<div {{ $attributes->class('flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.03]') }}>
    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</div>
    <div class="mt-2 text-2xl font-bold tabular-nums {{ $valueTone }}">{{ $value }}</div>
    @if($hint)<div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>@endif
    @if($href)
        <a href="{{ $href }}" class="mt-auto pt-2 text-xs font-semibold text-teal-700 hover:underline">{{ $linkLabel ?? 'View' }} →</a>
    @endif
</div>
