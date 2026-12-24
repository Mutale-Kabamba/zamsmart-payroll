@php
    $run = $item->payrollRun;
    $employee = $item->employee;
    $periodLabel = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('Y-m', $run->period)->format('F Y'), $run->period, false);
    $k = fn ($v) => 'K '.number_format((float) $v, 2);
@endphp
{{ $company->name }} — PAYSLIP · {{ strtoupper($periodLabel) }}

Hello {{ $employee->first_name }},

Your payslip for {{ $periodLabel }} is attached to this email as a PDF.@if($run->pay_date) Salary is paid on {{ $run->pay_date->format('j F Y') }}.@endif


NET PAY: {{ $k($item->net_pay) }}

Gross pay:          {{ $k($item->gross_pay) }}
@if((float) $item->paye > 0)
PAYE:             − {{ $k($item->paye) }}
@endif
@if((float) $item->napsa_employee > 0)
NAPSA:            − {{ $k($item->napsa_employee) }}
@endif
@if((float) $item->nhima_employee > 0)
NHIMA:            − {{ $k($item->nhima_employee) }}
@endif
@if((float) $item->voluntary_deductions_total > 0)
Other deductions: − {{ $k($item->voluntary_deductions_total) }}
@endif
Total deductions: − {{ $k($item->total_deductions) }}

Your past payslips, leave balance and annual P9 tax summary are in your self-service portal:
{{ route('portal.index') }}

If anything on your payslip looks wrong, reply to this email and HR will look into it.

--
Sent by ZamSmart Payroll on behalf of {{ $company->name }}.
This email contains confidential pay information intended only for {{ $employee->first_name }} {{ $employee->last_name }}.
