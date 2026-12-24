@extends('layouts.app')
@section('title', ($employee->exists ? 'Edit' : 'Add') . ' Employee — ZamSmart Payroll')

@section('content')
@php
    $firstDed = ($contract->recurring_deductions ?? [])[0] ?? ['name' => '', 'amount' => '', 'consent_signed' => true];
@endphp

<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $employee->exists ? "Edit {$employee->full_name}" : 'Add New Employee' }}</h1>
        <p class="text-sm text-slate-500">Profile, statutory identifiers, salary contract, and Section 68 deduction consent.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="text-sm text-slate-600 hover:underline">← Back to Employees</a>
</div>

<form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}" class="space-y-6">
    @csrf
    @if($employee->exists) @method('PUT') @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">1. Personal & Statutory Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Staff No *</label>
                <input name="staff_no" value="{{ old('staff_no', $employee->staff_no) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                <input name="first_name" value="{{ old('first_name', $employee->first_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                <input name="last_name" value="{{ old('last_name', $employee->last_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NRC Number</label>
                <input name="nrc_number" value="{{ old('nrc_number', $employee->nrc_number) }}" placeholder="123456/10/1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ZRA TPIN</label>
                <input name="tpin" value="{{ old('tpin', $employee->tpin) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA SSN</label>
                <input name="napsa_ssn" value="{{ old('napsa_ssn', $employee->napsa_ssn) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Number</label>
                <input name="nhima_number" value="{{ old('nhima_number', $employee->nhima_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email (for Payslips & ESS)</label>
                <input name="email" type="email" value="{{ old('email', $employee->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp Phone (e.g. 260977...)</label>
                <input name="whatsapp_phone" value="{{ old('whatsapp_phone', $employee->whatsapp_phone) }}" placeholder="260977000000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        @if(!$employee->user_id)
            <label class="mt-4 inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="create_portal_account" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Create Employee Self-Service portal login (default password: <code class="bg-slate-100 px-1 rounded">password</code>)</span>
            </label>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">2. Employment & Banking</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Job Title *</label>
                <input name="job_title" value="{{ old('job_title', $employee->job_title) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Department</label>
                <input name="department" value="{{ old('department', $employee->department) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Job Category (Minimum Wage Check) *</label>
                <select name="job_category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['domestic', 'general', 'shop', 'skilled', 'management'] as $cat)
                        <option value="{{ $cat }}" @selected(old('job_category', $employee->job_category) === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hire Date *</label>
                <input name="hire_date" type="date" value="{{ old('hire_date', $employee->hire_date?->toDateString() ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Annual Leave Balance (Days)</label>
                <input name="annual_leave_balance" type="number" step="0.5" value="{{ old('annual_leave_balance', $employee->annual_leave_balance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['active', 'inactive', 'terminated'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $employee->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Method *</label>
                <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['bank' => 'Bank Transfer', 'mobile_money' => 'Mobile Money', 'cash' => 'Cash'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('payment_method', $employee->payment_method) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bank / Mobile Provider</label>
                <input name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Account / Mobile Number</label>
                <input name="bank_account_no" value="{{ old('bank_account_no', $employee->bank_account_no) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">3. Active Salary Contract & Voluntary Deductions</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contract Type *</label>
                <select name="contract_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['permanent' => 'Permanent', 'fixed_term' => 'Fixed-Term (Gratuity Eligible)', 'casual' => 'Casual'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('contract_type', $contract->contract_type) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Basic Salary (ZMW) *</label>
                <input name="basic_salary" type="number" step="0.01" value="{{ old('basic_salary', $contract->basic_salary) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Gratuity % (Fixed-Term only)</label>
                <input name="gratuity_percent" type="number" step="1" value="{{ old('gratuity_percent', ($contract->gratuity_rate ?? 0) * 100) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Housing Allowance (ZMW)</label>
                <input name="housing_allowance" type="number" step="0.01" value="{{ old('housing_allowance', $contract->housing_allowance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Transport Allowance (ZMW)</label>
                <input name="transport_allowance" type="number" step="0.01" value="{{ old('transport_allowance', $contract->transport_allowance ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Other Taxable Allowances (ZMW)</label>
                <input name="other_taxable_allowances" type="number" step="0.01" value="{{ old('other_taxable_allowances', $contract->other_taxable_allowances ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contract End Date (Fixed-Term)</label>
                <input name="contract_end_date" type="date" value="{{ old('contract_end_date', $contract->end_date?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Recurring Voluntary Deduction Name</label>
                <input name="deduction_name" value="{{ old('deduction_name', $firstDed['name'] ?? '') }}" placeholder="e.g. Salary Advance / Co-op" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deduction Amount (ZMW)</label>
                <input name="deduction_amount" type="number" step="0.01" value="{{ old('deduction_amount', $firstDed['amount'] ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="deduction_consent" value="1" @checked(old('deduction_consent', $firstDed['consent_signed'] ?? true)) class="rounded border-slate-300 text-teal-600">
            <span>Written employee consent on file (required by Employment Code Act Section 68)</span>
        </label>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700">Cancel</a>
        <button type="submit" class="px-6 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save Employee</button>
    </div>
</form>
@endsection
