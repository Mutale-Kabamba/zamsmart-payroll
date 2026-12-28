@php
    $brand = \App\Support\CompanyBrand::for($company);
    $logo = \App\Support\CompanyBrand::logoUrl($company, 'light');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Hire Onboarding — {{ $company->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important;}</style>
</head>
<body class="bg-slate-50 min-h-screen py-8 px-4">
    <div class="max-w-2xl mx-auto space-y-5">
        <div class="text-center space-y-2">
            @if($logo)
                <img src="{{ $logo }}" alt="{{ $company->name }}" class="h-10 mx-auto object-contain">
            @endif
            <h1 class="text-2xl font-bold text-slate-900">{{ $company->name }}</h1>
            <p class="text-sm text-slate-500">Employee Self-Onboarding Form</p>
        </div>

        @if(session('submitted'))
            <div class="bg-white rounded-xl border border-emerald-200 p-8 text-center space-y-2">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 text-2xl font-bold">✓</div>
                <h2 class="text-xl font-bold text-slate-900">Details submitted!</h2>
                <p class="text-sm text-slate-600">Thank you. HR at <strong>{{ $company->name }}</strong> will verify and activate your employee profile shortly.</p>
            </div>
        @elseif($invite->status === 'activated')
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center space-y-2">
                <h2 class="text-lg font-bold text-slate-900">Onboarding already completed</h2>
                <p class="text-sm text-slate-500">Your profile has already been activated by HR.</p>
            </div>
        @elseif($invite->isExpired())
            <div class="bg-white rounded-xl border border-rose-200 p-8 text-center space-y-2">
                <h2 class="text-lg font-bold text-rose-700">This link has expired</h2>
                <p class="text-sm text-slate-500">Please ask HR at {{ $company->name }} to send you a fresh onboarding link.</p>
            </div>
        @else
            <form method="POST" action="{{ route('onboard.submit', $invite->token) }}"
                  x-data="{ method: @js(old('payment_method', 'bank')) }"
                  class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 space-y-6">
                @csrf

                @if($errors->any())
                    <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700">{{ $errors->first() }}</div>
                @endif

                <div class="space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">1. Personal &amp; Statutory Details</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                            <input name="first_name" required value="{{ old('first_name', $invite->first_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                            <input name="last_name" required value="{{ old('last_name', $invite->last_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NRC Number *</label>
                            <input name="nrc_number" required data-zs-validate="nrc" value="{{ old('nrc_number') }}" placeholder="123456/10/1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA TPIN</label>
                            <input name="tpin" data-zs-validate="tpin" value="{{ old('tpin') }}" placeholder="10 digits" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA SSN</label>
                            <input name="napsa_ssn" data-zs-validate="ssn" value="{{ old('napsa_ssn') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Number</label>
                            <input name="nhima_number" value="{{ old('nhima_number') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phone / WhatsApp *</label>
                            <input name="whatsapp_phone" required data-zs-validate="phone" value="{{ old('whatsapp_phone') }}" placeholder="097 / 077 / 057…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                            <input name="email" type="email" data-zs-validate="email" value="{{ old('email', $invite->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">2. How You'd Like to Be Paid</h2>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Method *</label>
                        <select name="payment_method" x-model="method" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="bank">Bank Transfer</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="cash">Cash</option>
                        </select>
                    </div>

                    <div x-show="method === 'bank'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank</label>
                            <select name="bank_name" :disabled="method !== 'bank'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Select bank…</option>
                                <optgroup label="Commercial Banks">
                                    @foreach($commercialBanks as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                                </optgroup>
                                <optgroup label="Building Society &amp; Savings Bank">
                                    @foreach($otherBanks as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
                                </optgroup>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Branch</label>
                            <input name="bank_branch" :disabled="method !== 'bank'" value="{{ old('bank_branch') }}" placeholder="Branch name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sort Code</label>
                            <input name="bank_sort_code" :disabled="method !== 'bank'" value="{{ old('bank_sort_code') }}" placeholder="Auto-filled (6 digits)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Code</label>
                            <input name="bank_code" :disabled="method !== 'bank'" value="{{ old('bank_code') }}" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">SWIFT / BIC</label>
                            <input name="bank_swift_code" :disabled="method !== 'bank'" value="{{ old('bank_swift_code') }}" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Account Number</label>
                            <input name="bank_account_no" :disabled="method !== 'bank'" value="{{ old('bank_account_no') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div x-show="method === 'mobile_money'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Money Number</label>
                            <input name="bank_account_no" :disabled="method !== 'mobile_money'" inputmode="tel" placeholder="097 / 077 / 057 / 096 / 095…"
                                   @input="const d = ($event.target.value || '').replace(/\D+/g, ''); const p = d.startsWith('260') ? d.slice(3, 5) : (d.startsWith('0') ? d.slice(1, 3) : d.slice(0, 2)); const prov = $el.closest('form').querySelector('[data-zs-momo-provider]'); if (prov) { if (['97','77','57'].includes(p)) prov.value = 'Airtel Money'; else if (['96','76','56'].includes(p)) prov.value = 'MTN MoMo'; else if (['95','75','55'].includes(p)) prov.value = 'Zamtel Kwacha'; }"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Money Provider</label>
                            <select name="bank_name" data-zs-momo-provider :disabled="method !== 'mobile_money'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Select provider…</option>
                                @foreach(\App\Support\PaymentDetails::PROVIDERS as $p)<option value="{{ $p['label'] }}">{{ $p['label'] }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-lg text-sm font-bold text-white transition" style="background: {{ $brand['primary'] }};">
                    Submit My Details
                </button>
            </form>
        @endif

        <p class="text-center text-[11px] text-slate-400">Powered by ZamSmart Payroll</p>
    </div>
    @include('partials._zambia-inputs')
</body>
</html>
