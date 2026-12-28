{{--
    <x-ui.input name="period" type="month" label="Payroll month" :value="now()->format('Y-m')" required />
    Old input is restored automatically; errors show under the field.
--}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'optional' => false, 'id' => null])
@php
    $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id = $id ?? 'f-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name));
    $invalid = $errors->has($errorKey);
    $current = $type === 'password' ? null : old($errorKey, $value);
@endphp
<x-ui.field :label="$label" :name="$name" :for="$id" :hint="$hint" :required="$required" :optional="$optional">
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if($current !== null) value="{{ $current }}" @endif
           @required($required)
           @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($hint) aria-describedby="{{ $id }}-hint" @endif
           {{ $attributes->class('zs-control w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30 disabled:bg-slate-50 disabled:text-slate-500') }}>
</x-ui.field>
