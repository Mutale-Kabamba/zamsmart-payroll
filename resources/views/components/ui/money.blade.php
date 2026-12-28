{{-- <x-ui.money :amount="$run->total_net" /> → K 12,345.00 (tabular figures, negatives in red) --}}
@props(['amount' => 0, 'currency' => 'K', 'decimals' => 2])
@php $amount = (float) $amount; @endphp
<span {{ $attributes->class(['tabular-nums whitespace-nowrap', 'text-rose-600' => $amount < 0]) }}>{{ $amount < 0 ? '−' : '' }}{{ $currency }} {{ number_format(abs($amount), $decimals) }}</span>
