@php
    $__deptValue = (string) ($value ?? '');
    $__deptOptions = \App\Models\Department::namesForActiveCompany();
    if ($__deptValue !== '' && ! in_array($__deptValue, $__deptOptions, true)) {
        array_unshift($__deptOptions, $__deptValue);
    }
    $__deptPlaceholder = $placeholder ?? 'Select department…';
    $__deptCustom = $allowCustom ?? true;
@endphp
<div x-data="{
    selected: @js($__deptValue),
    customMode: false,
    customValue: '',
    onPick(val) {
        if (val === '__custom__') {
            this.customMode = true;
            this.customValue = '';
            this.selected = '';
            this.$nextTick(() => this.$refs.customInput?.focus());
        } else {
            this.customMode = false;
            this.selected = val;
        }
    }
}" class="space-y-1.5">
    <select
        :name="customMode ? '' : 'department'"
        x-model="selected"
        @change="onPick($event.target.value)"
        x-show="!customMode"
        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
    >
        <option value="">{{ $__deptPlaceholder }}</option>
        @foreach($__deptOptions as $__opt)
            <option value="{{ $__opt }}">{{ $__opt }}</option>
        @endforeach
        @if($__deptCustom)
            <option value="__custom__">+ Add custom department…</option>
        @endif
    </select>

    @if($__deptCustom)
        <div x-show="customMode" x-cloak class="flex gap-1.5">
            <input
                type="text"
                x-ref="customInput"
                :name="customMode ? 'department' : ''"
                x-model="customValue"
                placeholder="Type custom department…"
                class="flex-1 min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
            >
            <button
                type="button"
                @click="customMode = false; selected = ''; customValue = ''"
                class="px-2.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap"
            >List</button>
        </div>
    @endif
</div>
