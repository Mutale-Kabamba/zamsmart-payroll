@extends('layouts.app')
@section('title', 'My Self-Service Portal — ZamSmart Payroll')

@section('content')
<div id="top" class="scroll-mt-20 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Welcome, {{ $employee->first_name }}</h1>
        <p class="text-sm text-slate-500">{{ $employee->job_title }} ({{ $employee->staff_no }}) • Annual Leave Balance: <strong class="text-teal-700">{{ number_format($employee->annual_leave_balance, 1) }} days</strong></p>
    </div>
    <div class="flex justify-center sm:justify-end">
        <a href="{{ route('portal.p9', $ytd['year']) }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
            ↓ Download {{ $ytd['year'] }} P9 Tax Summary
        </a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8 text-center sm:text-left">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD Gross</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['gross_pay'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD PAYE Paid</div>
        <div class="text-xl font-bold text-rose-700 tabular-nums mt-1">K {{ number_format($ytd['paye'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD NAPSA</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['napsa_employee'], 2) }}</div>
    </div>
    <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
        <div class="text-xs font-semibold uppercase text-teal-700">{{ $ytd['year'] }} YTD Net Pay</div>
        <div class="text-xl font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($ytd['net_pay'], 2) }}</div>
    </div>
</div>

@if($attendance)
    @include('portal._attendance')
@endif

{{-- Employment contracts: sign online --}}
@foreach($contracts->where('status', 'sent') as $contract)
    <div id="contracts" class="bg-white rounded-xl border-2 border-accent p-5 sm:p-6 mb-6" x-data="{ mode: null }">
        <h2 class="text-base font-bold text-slate-900">Your employment contract is ready to sign</h2>
        <p class="text-sm text-slate-600 mt-1">Read it carefully. If you agree, type your full name to sign. If something is wrong, tell HR what to change.</p>
        @error('contract')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        <div class="mt-4 flex flex-wrap gap-2 justify-center sm:justify-start">
            <a href="{{ route('portal.contracts.pdf', $contract) }}" target="_blank" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">Read the contract (PDF)</a>
            <button type="button" @click="mode = 'sign'" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Sign</button>
            <button type="button" @click="mode = 'decline'" class="px-4 py-2 rounded-lg text-slate-600 hover:bg-slate-100 text-sm font-semibold">Ask for changes</button>
        </div>
        <form x-show="mode === 'sign'" x-cloak method="POST" action="{{ route('portal.contracts.accept', $contract) }}" class="mt-4 space-y-3 max-w-md">
            @csrf
            <label class="block text-xs font-semibold text-slate-700">Type your full name: <span class="font-normal text-slate-500">{{ $contract->get('employee.full_name') }}</span></label>
            <input name="typed_name" required autocomplete="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <label class="flex items-start gap-2 text-xs text-slate-700"><input type="checkbox" name="agree" value="1" required class="mt-0.5"> I have read this contract and agree to its terms. I understand that typing my name is my electronic signature.</label>
            @error('agree')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <button class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Sign contract</button>
        </form>
        <form x-show="mode === 'decline'" x-cloak method="POST" action="{{ route('portal.contracts.decline', $contract) }}" class="mt-4 space-y-3 max-w-md">
            @csrf
            <textarea name="reason" required rows="3" placeholder="What should be changed?" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <button class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Send to HR</button>
        </form>
    </div>
@endforeach
@if($contracts->where('status', 'accepted')->isNotEmpty())
    <div class="mb-6 text-sm text-slate-600 text-center sm:text-left">
        Signed contracts:
        @foreach($contracts->where('status', 'accepted') as $contract)
            <a href="{{ route('portal.contracts.pdf', $contract) }}" target="_blank" class="font-semibold text-teal-700 hover:underline">signed {{ $contract->accepted_at->format('d M Y') }}</a>@if(! $loop->last), @endif
        @endforeach
    </div>
@endif

{{-- My Documents & HR Upload Prompts --}}
@php
    $pendingDocsCount = $documents->filter(fn ($d) => $d->isPendingAction())->count();
@endphp
<div id="documents" class="bg-white rounded-xl border {{ $pendingDocsCount > 0 ? 'border-amber-300' : 'border-slate-200' }} p-5 sm:p-6 mb-6 scroll-mt-20">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 text-center sm:text-left">
        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
            <h2 class="text-base font-bold text-slate-900">My Documents</h2>
            @if($pendingDocsCount > 0)
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                    {{ $pendingDocsCount }} Action Required
                </span>
            @endif
        </div>
        <p class="text-xs text-slate-500">Accepted formats: PDF, JPG, PNG, DOC/DOCX (max 5MB).</p>
    </div>

    @if($documents->isEmpty())
        <p class="text-sm text-slate-500 py-4 text-center">No documents have been requested by HR yet.</p>
    @else
        <div class="space-y-3">
            @foreach($documents as $doc)
                <div class="rounded-xl border p-4 {{ $doc->status === 'rejected' ? 'border-rose-200 bg-rose-50/40' : ($doc->status === 'requested' ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200 bg-slate-50/40') }}">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 text-center lg:text-left">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2">
                                <span class="font-semibold text-sm text-slate-900">{{ $doc->title }}</span>
                                @php
                                    $badge = match($doc->status) {
                                        'approved' => 'bg-emerald-100 text-emerald-700',
                                        'uploaded' => 'bg-sky-100 text-sky-700',
                                        'rejected' => 'bg-rose-100 text-rose-700',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                    $label = match($doc->status) {
                                        'uploaded' => 'SUBMITTED • PENDING REVIEW',
                                        'approved' => 'VERIFIED',
                                        'rejected' => 'RE-UPLOAD REQUIRED',
                                        default => 'UPLOAD REQUESTED',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badge }}">{{ $label }}</span>
                                @if($doc->due_date && $doc->isPendingAction())
                                    <span class="text-[11px] {{ $doc->due_date->isPast() ? 'text-rose-600 font-bold' : 'text-amber-700 font-medium' }}">
                                        Due {{ $doc->due_date->format('d M Y') }}
                                    </span>
                                @endif
                            </div>
                            @if($doc->instructions)
                                <p class="text-xs text-slate-600 mt-1">{{ $doc->instructions }}</p>
                            @endif
                            @if($doc->status === 'rejected' && $doc->review_note)
                                <p class="text-xs text-rose-700 font-medium mt-1">HR feedback: "{{ $doc->review_note }}"</p>
                            @endif
                            @if($doc->original_filename)
                                <p class="text-[11px] text-teal-700 mt-1">
                                    📎 {{ $doc->original_filename }} ({{ $doc->formattedFileSize() }})
                                    @if($doc->expires_at) • Expires {{ $doc->expires_at->format('d M Y') }} @endif
                                </p>
                            @endif
                        </div>

                        <div class="shrink-0 flex justify-center lg:justify-end">
                            @if($doc->status === 'approved')
                                @if($doc->file_path)
                                    <a href="{{ route('documents.download', $doc) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-xs font-semibold text-slate-700">Download</a>
                                @endif
                            @else
                                <form method="POST" action="{{ route('portal.documents.upload', $doc) }}" enctype="multipart/form-data" class="flex flex-wrap items-center justify-center lg:justify-end gap-2">
                                    @csrf
                                    <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                                           class="text-xs file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 max-w-[230px]">
                                    @if($doc->requirement?->has_expiry)
                                        <input type="date" name="expires_at" value="{{ $doc->expires_at?->toDateString() }}" title="Document Expiry Date"
                                               class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                                    @endif
                                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                                        {{ $doc->file_path ? 'Replace File' : 'Upload' }}
                                    </button>
                                    @if($doc->file_path)
                                        <a href="{{ route('documents.download', $doc) }}" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700">View</a>
                                    @endif
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div id="payslips" class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 scroll-mt-20">
        <h2 class="text-base font-bold text-slate-900 mb-4">My Payslip Vault</h2>
        <p x-data="{ offline: ! navigator.onLine }" @online.window="offline = false" @offline.window="offline = true" x-show="offline" x-cloak
           class="mb-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">You're offline. Payslips you opened recently, and your latest three, still open.</p>
        @if($payslips->isEmpty())
            <p class="text-sm text-slate-500 py-6 text-center">No approved payslips available yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2">Period</th>
                            <th class="py-2 text-right">Gross</th>
                            <th class="py-2 text-right">Deductions</th>
                            <th class="py-2 text-right">Net Pay</th>
                            <th class="py-2 text-right">Download</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payslips as $slip)
                            <tr>
                                <td class="py-3 font-semibold">{{ $slip->payrollRun->period }}</td>
                                <td class="py-3 text-right tabular-nums">K {{ number_format($slip->gross_pay, 2) }}</td>
                                <td class="py-3 text-right tabular-nums">K {{ number_format($slip->total_deductions, 2) }}</td>
                                <td class="py-3 text-right font-bold text-teal-700 tabular-nums">K {{ number_format($slip->net_pay, 2) }}</td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('payslips.download', $slip) }}" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">Download PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div id="leave" class="bg-white rounded-xl border border-slate-200 p-6 scroll-mt-20">
        <h2 class="text-base font-bold text-slate-900 mb-3">Request Leave</h2>
        <div class="grid grid-cols-2 gap-2 mb-4">
            @foreach($leaveBalances as $row)
                @continue($row['balance'] === null)
                <div class="rounded-lg bg-slate-50 border border-slate-100 px-3 py-2">
                    <div class="text-[11px] text-slate-500 truncate">{{ $row['type']->name }}</div>
                    <div class="text-sm font-bold {{ $row['available'] < 0 ? 'text-red-600' : 'text-navy' }}">{{ rtrim(rtrim(number_format($row['available'], 1), '0'), '.') }} <span class="text-[11px] font-normal text-slate-500">days left</span></div>
                </div>
            @endforeach
        </div>
        @error('leave')<p class="mb-2 text-xs text-red-600">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('portal.leave.store') }}" x-data="leaveDays(@js($holidays))" class="space-y-3 mb-6">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Leave Type</label>
                <select name="leave_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($leaveBalances as $code => $row)
                        <option value="{{ $code }}" @selected(old('leave_type') === $code)>{{ $row['type']->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">First day</label>
                    <input type="date" name="start_date" x-model="start" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Last day</label>
                    <input type="date" name="end_date" x-model="end" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700" x-show="start && start === end"><input type="checkbox" name="half_day" value="1" x-model="half"> Half day only</label>
            <p class="text-xs text-slate-600" x-show="start && end"><strong class="text-navy" x-text="label()"></strong></p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason</label>
                <input name="reason" value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Submit Request</button>
        </form>

        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Recent Leave Requests</h3>
        <div class="space-y-2 text-xs">
            @forelse($leaveRequests->take(5) as $req)
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-100">
                    <div>
                        <span class="font-semibold">{{ $leaveBalances[$req->leave_type]['type']->name ?? ucfirst($req->leave_type) }}</span> • {{ rtrim(rtrim(number_format($req->days, 1), '0'), '.') }}d
                        <div class="text-slate-500">{{ $req->start_date->format('d M') }} – {{ $req->end_date->format('d M Y') }}</div>
                    </div>
                    <div class="text-right">
                        <span class="px-2 py-0.5 rounded-full font-semibold {{ match($req->status) { 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700', 'cancelled' => 'bg-slate-100 text-slate-500', default => 'bg-amber-100 text-amber-700' } }}">
                            {{ strtoupper($req->status) }}
                        </span>
                        @if($req->status === 'pending' || ($req->status === 'approved' && $req->start_date->isFuture()))
                            <form method="POST" action="{{ route('portal.leave.cancel', $req) }}" class="mt-1" onsubmit="return confirm('Withdraw this leave request?')">@csrf
                                <button class="text-[11px] text-red-600 hover:underline">Withdraw</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-slate-500">No requests yet.</p>
            @endforelse
        </div>
    </div>

    <div id="requests" class="bg-white rounded-xl border border-slate-200 p-6 scroll-mt-20" x-data="{ open: {{ $errors->hasAny(['payment_method', 'bank_name', 'bank_account_no']) ? 'true' : 'false' }}, method: '{{ old('payment_method', $employee->payment_method) }}' }">
        <h2 class="text-base font-bold text-slate-900 mb-1">How I'm paid</h2>
        <div class="text-sm text-slate-700">
            {{ \App\Models\BankDetailChange::PAYMENT_METHODS[$employee->payment_method] ?? ucfirst($employee->payment_method) }}
            @if($employee->bank_account_no)
                • {{ $employee->bank_name }} • ending {{ substr(preg_replace('/\D/', '', $employee->bank_account_no), -4) }}
            @endif
        </div>
        @if($bankChange?->status === 'pending')
            <p class="mt-2 text-xs text-amber-700">Your change request ({{ collect($bankChange->diff())->map(fn ($r) => $r['label'].': '.($r['to'] ?? '—'))->implode(', ') }}) is waiting for approval.</p>
        @elseif($bankChange?->status === 'rejected')
            <p class="mt-2 text-xs text-rose-700">Your last change request was declined{{ $bankChange->decision_note ? ': '.$bankChange->decision_note : '' }}.</p>
        @endif
        <button type="button" @click="open = ! open" class="mt-3 text-xs font-semibold text-teal-700 hover:underline">Change payment details</button>
        <form x-show="open" x-cloak method="POST" action="{{ route('portal.bank-change.store') }}" class="mt-3 space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Paid by</label>
                <select name="payment_method" x-model="method" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    @foreach(\App\Models\BankDetailChange::PAYMENT_METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div x-show="method !== 'cash'" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="method === 'mobile_money' ? 'Provider (Airtel, MTN, Zamtel)' : 'Bank'"></label>
                    <input name="bank_name" value="{{ old('bank_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    @error('bank_name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div x-show="method === 'bank'" class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Branch</label>
                        <input name="bank_branch" value="{{ old('bank_branch') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sort code</label>
                        <input name="bank_sort_code" inputmode="numeric" value="{{ old('bank_sort_code') }}" placeholder="6 digits" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="method === 'mobile_money' ? 'Mobile number' : 'Account number'"></label>
                    <input name="bank_account_no" inputmode="numeric" value="{{ old('bank_account_no') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    @error('bank_account_no')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason <span class="font-normal text-slate-400">(optional)</span></label>
                <input name="reason" value="{{ old('reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <p class="text-xs text-slate-500">For your safety, HR confirms every change before it is used. You keep being paid to your current account until then.</p>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Send request</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-1">Salary advance</h2>
        <p class="text-xs text-slate-500 mb-3">Repaid from your salary in equal monthly amounts, starting next month.</p>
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
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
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
@include('partials.leave-days-script')
<script>
    // Keep the latest payslips on the phone so they open without signal.
    if ('serviceWorker' in navigator && navigator.onLine) {
        navigator.serviceWorker.ready.then((reg) => reg.active && reg.active.postMessage({
            type: 'cache-payslips',
            urls: @js($payslips->take(3)->map(fn ($slip) => route('payslips.download', $slip))->values()),
        }));
    }
</script>
@endsection
