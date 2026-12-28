<?php

namespace App\Services\Payroll;

use App\Models\PayrollItem;
use App\Services\LoanService;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

class PayslipPdfService
{
    public function generate(PayrollItem $item, bool $force = false): string
    {
        $item->loadMissing(['payrollRun.statutoryRuleVersion', 'payrollRun.company', 'employee.activeContract', 'lines']);

        $relativePath = $item->payrollRun->company->storagePath("payslips/{$item->payrollRun->period}/{$item->employee->staff_no}-{$item->payrollRun->period}.pdf");

        if (! $force && $item->pdf_path && Storage::disk()->exists($item->pdf_path)) {
            return $item->pdf_path;
        }

        $pdf = Pdf::loadView('pdf.payslip', $this->viewData($item))->setPaper('a5', 'landscape');
        \App\Support\PdfLock::apply($pdf, $item->employee);

        Storage::disk()->put($relativePath, $pdf->output());
        $item->update(['pdf_path' => $relativePath]);

        return $relativePath;
    }

    /** Everything the payslip template needs (also used to check the payslip as HTML). */
    public function viewData(PayrollItem $item): array
    {
        $item->loadMissing(['payrollRun.statutoryRuleVersion', 'payrollRun.company', 'employee.activeContract', 'lines']);
        $company = $item->payrollRun->company;
        $year = substr($item->payrollRun->period, 0, 4);

        // Year to date = earlier locked (approved/paid) runs of the same year + this payslip.
        // Other draft runs are excluded so unfinished or abandoned drafts never inflate YTD totals.
        $ytdItems = PayrollItem::query()
            ->where('employee_id', $item->employee_id)
            ->where(function ($q) use ($year, $item) {
                $q->whereKey($item->getKey())
                    ->orWhereHas('payrollRun', function ($run) use ($year, $item) {
                        $period = $item->payrollRun->period;
                        $run->where('period', 'like', "{$year}-%")
                            ->where(fn ($q) => $q->where('period', '<', $period)
                                // earlier runs of the same month (the regular run before a bonus run)
                                ->orWhere(fn ($q) => $q->where('period', $period)->where('sequence', '<', (int) $item->payrollRun->sequence)))
                            ->whereIn('status', ['approved', 'paid']);
                    });
            })
            ->get();

        $ytd = [
            'gross_pay' => round((float) $ytdItems->sum('gross_pay'), 2),
            'paye' => round((float) $ytdItems->sum('paye'), 2),
            'napsa_employee' => round((float) $ytdItems->sum('napsa_employee'), 2),
            'nhima_employee' => round((float) $ytdItems->sum('nhima_employee'), 2),
            'net_pay' => round((float) $ytdItems->sum('net_pay'), 2),
        ];

        return [
            'company' => $company,
            'item' => $item,
            'run' => $item->payrollRun,
            'employee' => $item->employee,
            'ytd' => $ytd,
            'loanBalances' => app(LoanService::class)->payslipBalances($item),
            'verifyUrl' => $item->verification_code ? route('payslips.verify', $item->verification_code) : null,
            'verifyQr' => $item->verification_code ? $this->qr(route('payslips.verify', $item->verification_code)) : null,
        ];
    }

    /** PNG data URI; DomPDF renders it without fetching anything. */
    private function qr(string $url): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 4,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ])))->render($url);
    }
}
