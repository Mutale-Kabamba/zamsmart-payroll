{{-- Company detail fields. Optional: $values (array|CompanyProfile) to pre-fill. Field names: company[...] --}}
@php
    $v = fn ($key) => old("company.$key", data_get($values ?? [], $key));
    $input = 'w-full border border-slate-300 bg-white px-4 py-2.5 text-[15px] text-navy-900 placeholder:text-slate-400 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15 transition';
    $label = 'block text-sm font-semibold text-navy-900 mb-1.5';
    $err = fn ($key) => $errors->first("company.$key");
@endphp
<div class="grid sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2">
        <label for="company_name" class="{{ $label }}">Registered company name *</label>
        <input id="company_name" name="company[name]" value="{{ $v('name') }}" required class="{{ $input }}" placeholder="As on your PACRA certificate">
        @if($err('name'))<p class="mt-1 text-sm text-rose-600">{{ $err('name') }}</p>@endif
    </div>
    <div>
        <label for="company_tpin" class="{{ $label }}">ZRA TPIN *</label>
        <input id="company_tpin" name="company[tpin]" value="{{ $v('tpin') }}" required inputmode="numeric" maxlength="10" class="{{ $input }} tabular-nums" placeholder="10 digits">
        @if($err('tpin'))<p class="mt-1 text-sm text-rose-600">{{ $err('tpin') }}</p>@endif
    </div>
    <div>
        <label for="company_pacra" class="{{ $label }}">PACRA registration no. *</label>
        <input id="company_pacra" name="company[pacra_number]" value="{{ $v('pacra_number') }}" required class="{{ $input }} tabular-nums">
        @if($err('pacra_number'))<p class="mt-1 text-sm text-rose-600">{{ $err('pacra_number') }}</p>@endif
    </div>
    <div>
        <label for="company_napsa" class="{{ $label }}">NAPSA employer no. *</label>
        <input id="company_napsa" name="company[napsa_employer_no]" value="{{ $v('napsa_employer_no') }}" required class="{{ $input }}">
        @if($err('napsa_employer_no'))<p class="mt-1 text-sm text-rose-600">{{ $err('napsa_employer_no') }}</p>@endif
    </div>
    <div>
        <label for="company_nhima" class="{{ $label }}">NHIMA employer no. *</label>
        <input id="company_nhima" name="company[nhima_employer_no]" value="{{ $v('nhima_employer_no') }}" required class="{{ $input }}">
        @if($err('nhima_employer_no'))<p class="mt-1 text-sm text-rose-600">{{ $err('nhima_employer_no') }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <label for="company_address" class="{{ $label }}">Physical address *</label>
        <input id="company_address" name="company[address]" value="{{ $v('address') }}" required class="{{ $input }}" placeholder="Plot, street, town">
        @if($err('address'))<p class="mt-1 text-sm text-rose-600">{{ $err('address') }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <label for="company_town" class="{{ $label }}">Town / district</label>
        @include('partials.town-select', ['name' => 'company[town]', 'id' => 'company_town', 'value' => $v('town'), 'class' => $input])
        @if($err('town'))<p class="mt-1 text-sm text-rose-600">{{ $err('town') }}</p>@endif
    </div>
    <div>
        <label for="company_email" class="{{ $label }}">Company email *</label>
        <input id="company_email" type="email" name="company[email]" value="{{ $v('email') }}" required class="{{ $input }}" placeholder="hr@company.co.zm">
        <p class="mt-1 text-xs text-slate-500">Employees' replies to payslips go here.</p>
        @if($err('email'))<p class="mt-1 text-sm text-rose-600">{{ $err('email') }}</p>@endif
    </div>
    <div>
        <label for="company_phone" class="{{ $label }}">Phone *</label>
        <input id="company_phone" name="company[phone]" value="{{ $v('phone') }}" required class="{{ $input }}" placeholder="+260 …">
        @if($err('phone'))<p class="mt-1 text-sm text-rose-600">{{ $err('phone') }}</p>@endif
    </div>
</div>
