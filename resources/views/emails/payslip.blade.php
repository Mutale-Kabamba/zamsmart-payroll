<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #0f766e;">{{ $company->name }}</h2>
    <p>Hello {{ $item->employee->first_name }},</p>
    <p>Please find attached your official payslip for <strong>{{ $item->payrollRun->period }}</strong> (Pay Date: {{ $item->payrollRun->pay_date->format('d M Y') }}).</p>
    <table style="border-collapse: collapse; margin: 16px 0; min-width: 300px;">
        <tr>
            <td style="padding: 6px 12px; border: 1px solid #e5e7eb;">Gross Pay</td>
            <td style="padding: 6px 12px; border: 1px solid #e5e7eb; text-align: right;">ZMW {{ number_format($item->gross_pay, 2) }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 12px; border: 1px solid #e5e7eb;">Total Deductions</td>
            <td style="padding: 6px 12px; border: 1px solid #e5e7eb; text-align: right;">ZMW {{ number_format($item->total_deductions, 2) }}</td>
        </tr>
        <tr style="background: #f0fdfa; font-weight: bold;">
            <td style="padding: 8px 12px; border: 1px solid #e5e7eb;">Net Pay</td>
            <td style="padding: 8px 12px; border: 1px solid #e5e7eb; text-align: right; color: #0f766e;">ZMW {{ number_format($item->net_pay, 2) }}</td>
        </tr>
    </table>
    <p style="font-size: 12px; color: #6b7280;">You can also view your historical payslips, leave balance, and P9 tax summary anytime in the Employee Self-Service portal.</p>
</body>
</html>
