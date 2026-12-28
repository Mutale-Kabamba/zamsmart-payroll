{{--
    Consistent data table inside a card.

    <x-ui.table>
        <x-slot:head><th class="px-4 py-3">Period</th><th class="px-4 py-3 text-right">Net</th></x-slot:head>
        <tr>...</tr>
    </x-ui.table>

    Money columns: add "text-right tabular-nums" to th/td.
--}}
@props(['bare' => false])
<div {{ $attributes->class(['overflow-x-auto', 'rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]' => ! $bare]) }}>
    <table class="w-full text-left text-sm">
        @isset($head)
            <thead class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody class="divide-y divide-slate-100">
            {{ $slot }}
        </tbody>
    </table>
</div>
