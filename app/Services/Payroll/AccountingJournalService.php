<?php

namespace App\Services\Payroll;

use App\Models\AccountingAccount;
use App\Models\PayrollRun;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generates strictly balanced double-entry Payroll & Bank Payment Journals
 * directly from a real PayrollRun using the company's customizable COA mapping.
 *
 * Guarantees:
 * - Net Salaries Payable (2100) equals exact total net_pay on payslips.
 * - Each account appears on one side only (debits & credits netted per account).
 * - Any cent rounding difference plugs cleanly to Rounding Differences (9998).
 */
class AccountingJournalService
{
    /** @return array{period: string, date: string, reference: string, lines: array<int, array{date: string, account: string, account_name: string, debit: float, credit: float, reference: string}>, total_debits: float, total_credits: float, balanced: bool, net_pay_check: float} */
    public function payrollJournal(PayrollRun $run): array
    {
        $run->loadMissing('items.lines');
        $map = AccountingAccount::mapFor($run->company_profile_id);
        $date = ($run->pay_date ?? now())->toDateString();
        $ref = "PAYROLL-{$run->period}-R{$run->id}";

        $items = $run->items;
        $gross = round((float) $items->sum('gross_pay'), 2);
        $net = round((float) $items->sum('net_pay'), 2);
        $paye = round((float) $items->sum('paye'), 2);
        $napsaEmp = round((float) $items->sum('napsa_employee'), 2);
        $napsaEr = round((float) $items->sum('napsa_employer'), 2);
        $nhimaEmp = round((float) $items->sum('nhima_employee'), 2);
        $nhimaEr = round((float) $items->sum('nhima_employer'), 2);
        $sdl = round((float) $items->sum('sdl_employer'), 2);
        $wcfcb = round((float) $items->sum('wcfcb_employer'), 2);
        $gratuity = round((float) $items->sum('gratuity_accrual'), 2);
        $voluntary = round((float) $items->sum(fn ($i) => $i->lines->where('category', 'deduction')->sum('amount')), 2);

        $netBalances = [];
        $post = function (string $key, float $debit = 0.0, float $credit = 0.0) use (&$netBalances, $map): void {
            if (abs($debit) < 0.001 && abs($credit) < 0.001) {
                return;
            }
            $acct = $map[$key];
            $code = $acct['code'];
            if (! isset($netBalances[$code])) {
                $netBalances[$code] = ['name' => $acct['name'], 'balance' => 0.0];
            }
            // Positive = debit, Negative = credit (ensures one side per account).
            $netBalances[$code]['balance'] += round($debit - $credit, 2);
        };

        // Core earnings & statutory liabilities
        $post('salaries_expense', debit: $gross);
        $post('net_salaries_payable', credit: $net);
        $post('paye_payable', credit: $paye);
        $post('napsa_payable', credit: round($napsaEmp + $napsaEr, 2));
        $post('nhima_payable', credit: round($nhimaEmp + $nhimaEr, 2));
        $post('third_party_deductions', credit: $voluntary);

        // Employer statutory contributions
        $post('employer_napsa_expense', debit: $napsaEr);
        $post('employer_nhima_expense', debit: $nhimaEr);
        if ($sdl > 0) {
            $post('employer_sdl_expense', debit: $sdl);
            $post('sdl_payable', credit: $sdl);
        }
        if ($wcfcb > 0) {
            $post('employer_wcfcb_expense', debit: $wcfcb);
            $post('wcfcb_payable', credit: $wcfcb);
        }

        // Monthly gratuity accrual (Dr Gratuity Expense, Cr Gratuity Liability)
        if ($gratuity > 0) {
            $post('gratuity_expense', debit: $gratuity);
            $post('gratuity_liability', credit: $gratuity);
        }

        // Plug any rounding delta into Rounding Differences (9998)
        $sumCheck = round(array_sum(array_column($netBalances, 'balance')), 2);
        if (abs($sumCheck) >= 0.01) {
            $post('rounding_differences', debit: $sumCheck < 0 ? abs($sumCheck) : 0, credit: $sumCheck > 0 ? $sumCheck : 0);
        }

        $lines = [];
        $totalDr = 0.0;
        $totalCr = 0.0;
        ksort($netBalances);

        foreach ($netBalances as $code => $entry) {
            $bal = round($entry['balance'], 2);
            if (abs($bal) < 0.01) {
                continue;
            }
            $dr = $bal > 0 ? $bal : 0.0;
            $cr = $bal < 0 ? abs($bal) : 0.0;
            $lines[] = [
                'date' => $date,
                'account' => (string) $code,
                'account_name' => $entry['name'],
                'debit' => $dr,
                'credit' => $cr,
                'reference' => $ref,
            ];
            $totalDr += $dr;
            $totalCr += $cr;
        }

        $totalDr = round($totalDr, 2);
        $totalCr = round($totalCr, 2);

        return [
            'period' => $run->period,
            'date' => $date,
            'reference' => $ref,
            'lines' => $lines,
            'total_debits' => $totalDr,
            'total_credits' => $totalCr,
            'balanced' => abs($totalDr - $totalCr) < 0.01,
            'net_pay_check' => $net,
        ];
    }

    /** Bank payment journal posted when salaries leave the bank (Dr Net Salaries Payable, Cr Bank). */
    public function bankPaymentJournal(PayrollRun $run): array
    {
        $run->loadMissing('items');
        $map = AccountingAccount::mapFor($run->company_profile_id);
        $date = ($run->pay_date ?? now())->toDateString();
        $ref = "BANKPAY-{$run->period}-R{$run->id}";
        $net = round((float) $run->items->sum('net_pay'), 2);

        $lines = $net > 0 ? [
            ['date' => $date, 'account' => $map['net_salaries_payable']['code'], 'account_name' => $map['net_salaries_payable']['name'], 'debit' => $net, 'credit' => 0.0, 'reference' => $ref],
            ['date' => $date, 'account' => $map['bank']['code'], 'account_name' => $map['bank']['name'], 'debit' => 0.0, 'credit' => $net, 'reference' => $ref],
        ] : [];

        return [
            'period' => $run->period,
            'date' => $date,
            'reference' => $ref,
            'lines' => $lines,
            'total_debits' => $net,
            'total_credits' => $net,
            'balanced' => true,
            'net_pay_check' => $net,
        ];
    }

    public function streamCsv(string $filename, array $journal): StreamedResponse
    {
        return response()->streamDownload(function () use ($journal) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Account', 'Account Name', 'Debit', 'Credit', 'Reference']);
            foreach ($journal['lines'] as $line) {
                fputcsv($out, [
                    $line['date'],
                    $line['account'],
                    $line['account_name'],
                    number_format($line['debit'], 2, '.', ''),
                    number_format($line['credit'], 2, '.', ''),
                    $line['reference'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
