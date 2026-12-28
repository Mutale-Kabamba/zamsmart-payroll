@extends('layouts.app')
@section('title', 'My Requests — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <h1 class="text-2xl font-bold text-slate-900">Requests &amp; Payment Details</h1>
    <p class="text-sm text-slate-500">Request changes to your payout account or apply for a salary advance.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    {{-- Payment Details Change --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6" x-data="{ open: {{ $errors->hasAny(['payment_method', 'bank_name', 'bank_account_no']) ? 'true' : 'false' }}, method: '{{ old('payment_method', $employee->payment_method) }}' }">
        <h2 class="text-base font-bold text-slate-900 mb-1">How I'm paid</h2>
        <div class="mt-2 rounded-lg bg-slate-50 border border-slate-100 p-3.5 text-sm text-slate-700 font-medium">
            {{ \App\Models\BankDetailChange::PAYMENT_METHODS[$employee->payment_method] ?? ucfirst($employee->payment_method) }}
            @if($employee->bank_account_no)
                • {{ $employee->bank_name }} • ending {{ substr(preg_replace('/\D/', '', $employee->bank_account_no), -4) }}
            @endif
        </div>
        @if($bankChange?->status === 'pending')
            <p class="mt-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">Your change request ({{ collect($bankChange->diff())->map(fn ($r) => $r['label'].': '.($r['to'] ?? '—'))->implode(', ') }}) is waiting for approval.</p>
        @elseif($bankChange?->status === 'rejected')
            <p class="mt-3 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">Your last change request was declined{{ $bankChange->decision_note ? ': '.$bankChange->decision_note : '' }}.</p>
        @endif
        <button type="button" @click="open = ! open" class="mt-4 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-navy-900">
            <span x-text="open ? 'Hide form' : 'Change payment details'"></span>
        </button>

        <form x-show="open" x-cloak method="POST" action="{{ route('portal.bank-change.store') }}" class="mt-4 pt-4 border-t border-slate-100 space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Paid by</label>
                <select name="payment_method" x-model="method" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    @foreach(\App\Models\BankDetailChange::PAYMENT_METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            @php
                $bozBanks = \App\Models\Bank::query()
                    ->where('is_active', true)
                    ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                    ->orderBy('short_name')
                    ->get(['short_name', 'category']);
                $commercialBanks = $bozBanks->where('category', 'commercial_bank')->pluck('short_name')->values();
                $otherBanks = $bozBanks->where('category', '!=', 'commercial_bank')->pluck('short_name')->values();
                if ($commercialBanks->isEmpty()) {
                    $commercialBanks = collect(['AB Bank', 'ABSA', 'Access', 'BOC', 'Citibank', 'Ecobank', 'FAB', 'FCB', 'FNB', 'Indo-Zambia', 'Stanbic', 'Stanchart', 'UBA', 'Zanaco', 'ZICB']);
                }
                if ($otherBanks->isEmpty()) {
                    $otherBanks = collect(['Natsave', 'ZNBS']);
                }
            @endphp
            <div x-show="method !== 'cash'" class="space-y-3">
                <div x-show="method === 'bank'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank</label>
                    <select name="bank_name" :disabled="method !== 'bank'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Select bank…</option>
                        <optgroup label="Commercial Banks">
                            @foreach($commercialBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name') === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Building Society &amp; Savings Bank">
                            @foreach($otherBanks as $b)
                                <option value="{{ $b }}" @selected(old('bank_name') === $b)>{{ $b }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('bank_name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div x-show="method === 'mobile_money'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Money Number</label>
                        <input name="bank_account_no" :disabled="method !== 'mobile_money'" inputmode="tel" value="{{ old('bank_account_no') }}"
                               placeholder="097 / 077 / 057 / 096 / 095…"
                               @input="const d = ($event.target.value || '').replace(/\D+/g, ''); const p = d.startsWith('260') ? d.slice(3, 5) : (d.startsWith('0') ? d.slice(1, 3) : d.slice(0, 2)); const prov = $el.closest('form').querySelector('[data-zs-momo-provider]'); if (prov) { if (['97','77','57'].includes(p)) prov.value = 'Airtel Money'; else if (['96','76','56'].includes(p)) prov.value = 'MTN MoMo'; else if (['95','75','55'].includes(p)) prov.value = 'Zamtel Kwacha'; }"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @error('bank_account_no')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        <p class="text-[11px] text-slate-400 mt-1">Airtel: 097/077/057 · MTN: 096/076/056 · Zamtel: 095/075/055.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Money Provider <span class="font-normal text-slate-400">(auto-filled)</span></label>
                        <select name="bank_name" data-zs-momo-provider :disabled="method !== 'mobile_money'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Select provider…</option>
                            @foreach(\App\Support\PaymentDetails::PROVIDERS as $p)
                                <option value="{{ $p['label'] }}" @selected(old('bank_name') === $p['label'])>{{ $p['label'] }}</option>
                            @endforeach
                        </select>
                        @error('bank_name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div x-show="method === 'bank'" class="space-y-3">
                    <div class="flex flex-col sm:grid sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Branch</label>
                            <input name="bank_branch" value="{{ old('bank_branch', $employee->bank_branch) }}" placeholder="Search branch or type custom…" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sort code</label>
                            <input name="bank_sort_code" inputmode="numeric" value="{{ old('bank_sort_code', $employee->bank_sort_code) }}" placeholder="Auto-filled (6 digits)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="flex flex-col sm:grid sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Code</label>
                            <input name="bank_code" value="{{ old('bank_code', $employee->bank_code) }}" placeholder="Auto-filled (e.g. 01)" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono">
                        </div>
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">SWIFT / BIC Code</label>
                            <input name="bank_swift_code" value="{{ old('bank_swift_code', $employee->bank_swift_code) }}" placeholder="Auto-filled (e.g. ZNCOZMLU)" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-mono uppercase">
                        </div>
                    </div>
                </div>
                <div x-show="method === 'bank'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Account number</label>
                    <input name="bank_account_no" :disabled="method !== 'bank'" inputmode="numeric" value="{{ old('bank_account_no') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @error('bank_account_no')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason <span class="font-normal text-slate-400">(optional)</span></label>
                <input name="reason" value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>

            @if(app(\App\Services\WhatsApp\WaApiClient::class)->isConfigured() && filled($employee->whatsapp_phone))
                <div class="rounded-lg border border-teal-200 bg-teal-50/50 p-3 space-y-2" x-data="{
                    sending: false,
                    sentMsg: '',
                    errMsg: '',
                    async sendBankOtp() {
                        this.sending = true; this.sentMsg = ''; this.errMsg = '';
                        try {
                            const res = await fetch(@js(route('profile.phone.send-otp')), {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({ phone: @js((string) $employee->whatsapp_phone) }),
                            });
                            const d = await res.json();
                            if (!res.ok || !d.ok) throw new Error(d.error || d.message || 'Could not send OTP.');
                            this.sentMsg = '6-digit security code sent to your WhatsApp.';
                        } catch (e) { this.errMsg = e.message; } finally { this.sending = false; }
                    }
                }">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-slate-800">WhatsApp Security Code (OTP)</label>
                        <button type="button" @click="sendBankOtp()" :disabled="sending"
                                class="px-2.5 py-1 rounded border border-teal-300 bg-white hover:bg-teal-50 text-[11px] font-semibold text-teal-800 disabled:opacity-50">
                            <span x-show="!sending">Send OTP</span>
                            <span x-show="sending" x-cloak>Sending…</span>
                        </button>
                    </div>
                    <input type="text" name="whatsapp_otp" maxlength="6" inputmode="numeric" placeholder="Enter 6-digit code from WhatsApp"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-mono">
                    @error('whatsapp_otp')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    <p x-show="sentMsg" x-cloak x-text="sentMsg" class="text-[11px] text-teal-700 font-medium"></p>
                    <p x-show="errMsg" x-cloak x-text="errMsg" class="text-[11px] text-rose-600"></p>
                </div>
            @endif

            <p class="text-xs text-slate-500">For your safety, HR confirms every change before it is used. You keep being paid to your current account until then.</p>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Send request</button>
        </form>
    </div>

    {{-- Salary Advance & Loans --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-1">Salary advance</h2>
        <p class="text-xs text-slate-500 mb-4">Repaid from your salary in equal monthly amounts, starting next month.</p>
        @error('advance')<p class="mb-2 text-xs text-red-600">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('portal.advances.store') }}" x-data="{ amount: {{ (float) old('principal', 0) }}, months: {{ (int) old('months', 1) }} }" class="space-y-3 mb-6">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Amount (K)</label>
                    <input type="number" name="principal" step="0.01" min="1" required x-model.number="amount" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Repay over</label>
                    <select name="months" x-model.number="months" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        @foreach([1, 2, 3, 4, 6, 9, 12] as $m)<option value="{{ $m }}">{{ $m }} {{ Str::plural('month', $m) }}</option>@endforeach
                    </select>
                </div>
            </div>
            <p class="text-xs text-slate-500" x-show="amount > 0">About <strong class="text-navy" x-text="'K ' + (amount / months).toFixed(2)"></strong> a month.</p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason</label>
                <input name="reason" required value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <label class="flex items-start gap-2 text-xs text-slate-700">
                <input type="checkbox" name="consent_signed" value="1" required class="mt-0.5">
                <span>I agree that the advance is deducted from my salary as shown above.</span>
            </label>
            @error('consent_signed')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Request advance</button>
        </form>

        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">My loans &amp; advances</h3>
        <div class="space-y-2 text-xs">
            @forelse($loans as $loan)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold">{{ $loan->typeLabel() }} • K {{ number_format($loan->principal, 2) }}</span>
                        <span class="px-2 py-0.5 rounded-full font-semibold {{ $loan->statusClasses() }}">{{ $loan->statusLabel() }}</span>
                    </div>
                    @if($loan->reason)<div class="mt-0.5 text-slate-500">{{ $loan->reason }}</div>@endif
                    @if(in_array($loan->status, ['active', 'settled']))
                        <div class="mt-1.5 h-1.5 rounded-full bg-white overflow-hidden"><div class="h-full bg-accent" style="width: {{ $loan->principal > 0 ? round($loan->repaidAmount() / $loan->principal * 100) : 0 }}%"></div></div>
                        <div class="mt-1 text-slate-500">K {{ number_format($loan->balance, 2) }} left • K {{ number_format($loan->instalment, 2) }}/month</div>
                    @elseif($loan->status === 'rejected' && $loan->decision_note)
                        <div class="mt-1 text-slate-500">{{ $loan->decision_note }}</div>
                    @endif
                </div>
            @empty
                <p class="text-slate-500">None yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
