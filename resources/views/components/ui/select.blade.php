{{--
    <x-ui.select name="run_type" label="Type" :options="['bonus' => 'Bonus']" :value="old('run_type')" placeholder="Choose…" />
    Or pass your own <option>s in the slot.
--}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'required' => false, 'optional' => false, 'id' => null])
@php
    $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id = $id ?? 'f-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name));
    $invalid = $errors->has($errorKey);
    $current = (string) old($errorKey, $value);
@endphp
<x-ui.field :label="$label" :name="$name" :for="$id" :hint="$hint" :required="$required" :optional="$optional">
    <select id="{{ $id }}" name="{{ $name }}" @required($required)
            @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($hint) aria-describedby="{{ $id }}-hint" @endif
            {{ $attributes->class('zs-control w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30 disabled:bg-slate-50') }}>
        @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-ui.field>
