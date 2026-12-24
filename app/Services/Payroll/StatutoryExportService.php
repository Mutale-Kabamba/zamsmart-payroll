<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatutoryExportService
{
    public function exportCsv(PayrollRun $run, string $type): StreamedResponse
    {
        $run->loadMissing(['items.employee']);

        return match ($type) {
            'zra-paye' => $this->streamCsv(
                "ZRA_PAYE_{$run->period}.csv",
                ['TPIN', 'Staff No', 'Employee Name', 'NRC', 'Gross Pay (ZMW)', 'Taxable Pay (ZMW)', 'PAYE Deducted (ZMW)'],
                $run->items->map(fn ($item) => [
                    $item->employee->tpin,
                    $item->employee->staff_no,
                    $item->employee->full_name,
                    $item->employee->nrc_number,
                    number_format($item->gross_pay, 2, '.', ''),
                    number_format($item->taxable_pay, 2, '.', ''),
                    number_format($item->paye, 2, '.', ''),
                ])->all()
            ),
            'napsa' => $this->streamCsv(
                "NAPSA_Return_{$run->period}.csv",
                ['NAPSA SSN', 'NRC', 'Full Name', 'Gross Earnings (ZMW)', 'Employee 5% (ZMW)', 'Employer 5% (ZMW)', 'Total 10% (ZMW)'],
                $run->items->map(fn ($item) => [
                    $item->employee->napsa_ssn,
                    $item->employee->nrc_number,
                    $item->employee->full_name,
                    number_format($item->gross_pay, 2, '.', ''),
                    number_format($item->napsa_employee, 2, '.', ''),
                    number_format($item->napsa_employer, 2, '.', ''),
                    number_format($item->napsa_employee + $item->napsa_employer, 2, '.', ''),
                ])->all()
            ),
            'nhima' => $this->streamCsv(
                "NHIMA_Return_{$run->period}.csv",
                ['NHIMA Number', 'NRC', 'Full Name', 'Basic Salary (ZMW)', 'Employee 1% (ZMW)', 'Employer 1% (ZMW)', 'Total 2% (ZMW)'],
                $run->items->map(fn ($item) => [
                    $item->employee->nhima_number,
                    $item->employee->nrc_number,
                    $item->employee->full_name,
                    number_format($item->basic_salary, 2, '.', ''),
                    number_format($item->nhima_employee, 2, '.', ''),
                    number_format($item->nhima_employer, 2, '.', ''),
                    number_format($item->nhima_employee + $item->nhima_employer, 2, '.', ''),
                ])->all()
            ),
            'bank-batch' => $this->streamCsv(
                "Bank_Payment_Batch_{$run->period}.csv",
                ['Staff No', 'Beneficiary Name', 'Payment Method', 'Bank / Provider', 'Branch', 'Account / Mobile No', 'Net Pay (ZMW)', 'Reference'],
                $run->items->map(fn ($item) => [
                    $item->employee->staff_no,
                    $item->employee->full_name,
                    strtoupper($item->employee->payment_method),
                    $item->employee->bank_name,
                    $item->employee->bank_branch,
                    $item->employee->bank_account_no,
                    number_format($item->net_pay, 2, '.', ''),
                    "SALARY {$run->period}",
                ])->all()
            ),
            default => abort(404, 'Unknown export schedule type.'),
        };
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens CSV cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
