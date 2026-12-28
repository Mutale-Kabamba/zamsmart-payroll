@extends('layouts.app')
@section('title', 'Leave types — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">← Settings</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">Leave types</h1>
    <p class="text-sm text-slate-500">Defaults follow the Employment Code Act No. 3 of 2019. Check them against your contracts and adjust if you give more.</p>
</div>

{{-- Organisation Default Leave Rates --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6"
     x-data="{
         rate: @js($company?->leave_accrual_rate ?? 2.0),
         divisor: @js($company?->leave_daily_divisor ?? 22),
         sampleBasic: 11000,
         dailySample() {
             const d = Math.max(1, Number(this.divisor || 22));
             return 'K' + (this.sampleBasic / d).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
         }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Organisation Leave Rates</h2>
            <p class="text-xs text-slate-500 mt-0.5">Default monthly accrual and daily payout divisor. Individual employees can still override these on their contract.</p>
        </div>
        <span class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 whitespace-nowrap self-start sm:self-auto">
            On K11,000 basic → 1 day = <strong class="text-slate-900 tabular-nums" x-text="dailySample()"></strong>
        </span>
    </div>
    <form method="POST" action="{{ route('settings.leave-types.rates') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Accrual Rate (days / month)</label>
            <input type="number" step="0.25" min="2" max="10" name="leave_accrual_rate" x-model="rate" placeholder="2.0"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('leave_accrual_rate')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Daily Rate Divisor (days / month)</label>
            <select name="leave_daily_divisor" x-model="divisor" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="22">22 working days (standard)</option>
                <option value="24">24 days</option>
                <option value="26">26 days (6-day week)</option>
                <option value="30">30 calendar days</option>
            </select>
            @error('leave_daily_divisor')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
            Save Leave Rates
        </button>
    </form>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-3">
        @foreach($types as $type)
            <form method="POST" action="{{ route('settings.leave-types.update', $type) }}" class="bg-white rounded-xl border border-slate-200 p-4 grid gap-3 sm:grid-cols-6 items-end {{ $type->is_active ? '' : 'opacity-60' }}">
                @csrf @method('PUT')
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
                    <input name="name" value="{{ $type->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Days a year</label>
                    @if($type->accrues)
                        <div class="text-xs text-slate-500 py-2">Earned via payroll</div>
                    @else
                        <input name="days_per_year" type="number" step="0.5" min="0" value="{{ $type->days_per_year }}" placeholder="No limit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @endif
                </div>
                <div class="sm:col-span-2 space-y-1 text-xs text-slate-700">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_paid" value="1" @checked($type->is_paid)> Paid</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="allow_negative" value="1" @checked($type->allow_negative)> May go below zero</label>
                    @if($type->code !== 'annual')
                        <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($type->is_active)> In use</label>
                    @endif
                </div>
                <button class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Save</button>
            </form>
        @endforeach

        <form method="POST" action="{{ route('settings.leave-types.store') }}" class="bg-white rounded-xl border border-dashed border-slate-300 p-4 grid gap-3 sm:grid-cols-6 items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">New leave type</label>
                <input name="name" required placeholder="e.g. Study leave" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                @error('code')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Days a year</label>
                <input name="days_per_year" type="number" step="0.5" min="0" placeholder="No limit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 space-y-1 text-xs text-slate-700">
                <label class="flex items-center gap-2"><input type="checkbox" name="is_paid" value="1" checked> Paid</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="allow_negative" value="1"> May go below zero</label>
            </div>
            <button class="px-3 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Add</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900">Public holidays {{ $year }}</h2>
        <p class="text-xs text-slate-500 mb-3">Not counted as leave days. Sunday holidays are observed on Monday. Ask ZamSmart support to add a one-off holiday declared by the President.</p>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach($holidays as $date => $name)
                <li class="py-1.5 flex justify-between gap-2"><span>{{ $name }}</span><span class="text-slate-500 tabular-nums whitespace-nowrap">{{ \Carbon\Carbon::parse($date)->format('d M') }}</span></li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
