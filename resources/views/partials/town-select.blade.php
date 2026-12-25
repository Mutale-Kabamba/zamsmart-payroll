{{-- Zambia district town picker. Params: $name, $value, $class, $id (all but $name optional). --}}
<select name="{{ $name }}" @isset($id) id="{{ $id }}" @endisset class="{{ $class ?? 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white' }}">
    <option value="">Choose a town / district</option>
    @foreach (\App\Support\ZambiaPlaces::byProvince() as $province => $towns)
        <optgroup label="{{ $province }} Province">
            @foreach ($towns as $town)
                <option value="{{ $town }}" @selected(($value ?? null) === $town)>{{ $town }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
