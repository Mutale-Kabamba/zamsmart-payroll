<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>P9 Tax Summary {{ $year }} — {{ $employee->staff_no }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { color: #05214f; font-size: 16px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; }
        th { background: #f1f5f9; text-align: left; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Annual PAYE & Statutory Tax Certificate (P9 Summary) — {{ $year }}</h1>
    <div><strong>Employer:</strong> {{ $company->name }} (TPIN: {{ $company->tpin }})</div>
    <div><strong>Employee:</strong> {{ $employee->full_name }} ({{ $employee->staff_no }}) | NRC: {{ $employee->nrc_number }} | TPIN: {{ $employee->tpin }}</div>

    <table>
        <thead>
            <tr>
                <th>Period</th>
                <th class="num">Basic Salary</th>
                <th class="num">Gross Pay</th>
                <th class="num">Taxable Pay</th>
                <th class="num">PAYE Paid</th>
                <th class="num">NAPSA (Emp)</th>
                <th class="num">NHIMA (Emp)</th>
                <th class="num">Net Pay</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td>{{ $item->payrollRun->period }}</td>
                    <td class="num">{{ number_format($item->basic_salary, 2) }}</td>
                    <td class="num">{{ number_format($item->gross_pay, 2) }}</td>
                    <td class="num">{{ number_format($item->taxable_pay, 2) }}</td>
                    <td class="num">{{ number_format($item->paye, 2) }}</td>
                    <td class="num">{{ number_format($item->napsa_employee, 2) }}</td>
                    <td class="num">{{ number_format($item->nhima_employee, 2) }}</td>
                    <td class="num">{{ number_format($item->net_pay, 2) }}</td>
                </tr>
            @endforeach
            <tr style="font-weight: bold; background: #eff7ff;">
                <td>TOTAL ({{ $year }})</td>
                <td class="num">{{ number_format($items->sum('basic_salary'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('gross_pay'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('taxable_pay'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('paye'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('napsa_employee'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('nhima_employee'), 2) }}</td>
                <td class="num">{{ number_format($items->sum('net_pay'), 2) }}</td>
            </tr>
        </tbody>
    </table>
    @include('pdf._brand-footer', ['company' => $company ?? null])
</body>
</html>
