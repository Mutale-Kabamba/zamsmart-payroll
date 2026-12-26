<?php

namespace App\Services;

use App\Models\ErpConnector;
use App\Models\ErpJournalLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Formats balanced Zambian payroll journals for Sage Pastel, QuickBooks, Xero, Tally Prime XML,
 * Generic CSV/JSON, and dispatches HMAC-SHA256 signed webhook payloads.
 */
class ErpConnectorService
{
    /**
     * Generates a synthetic balanced journal preview (keeps Super Admin zero-visibility into employer payrolls).
     *
     * @return array{lines: array<int, array<string, mixed>>, total_debits: float, total_credits: float, balanced: bool, period: string}
     */
    public function sampleJournal(ErpConnector $connector, string $period = '2026-12'): array
    {
        $map = array_merge(ErpConnector::defaultZambianMappings(), $connector->account_mappings ?? []);

        $amounts = [
            'basic_salaries' => 50000.00,
            'overtime_night' => 2500.00,
            'allowances' => 17500.00,
            'napsa_employer' => 3500.00,
            'nhima_employer' => 500.00,
            'sdl_employer' => 350.00,
            'wcfcb_employer' => 1050.00,
            'gratuity_expense' => 2000.00,
            // Credits (exactly sum to 77,400.00)
            'net_pay_payable' => 53200.00,
            'paye_payable' => 9800.00,
            'napsa_payable' => 7000.00,
            'nhima_payable' => 1000.00,
            'sdl_payable' => 350.00,
            'wcfcb_payable' => 1050.00,
            'gratuity_provision' => 2000.00,
            'voluntary_deductions' => 3000.00,
        ];

        $lines = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;

        foreach ($amounts as $key => $amount) {
            $meta = $map[$key] ?? ['code' => '9999', 'name' => ucfirst(str_replace('_', ' ', $key)), 'type' => 'debit'];
            $isDebit = ($meta['type'] ?? 'debit') === 'debit';
            $debit = $isDebit ? $amount : 0.0;
            $credit = $isDebit ? 0.0 : $amount;
            $totalDebits += $debit;
            $totalCredits += $credit;

            $lines[] = [
                'date' => now()->endOfMonth()->toDateString(),
                'reference' => "PAY-{$period}",
                'key' => $key,
                'account_code' => $meta['code'],
                'account_name' => $meta['name'],
                'department' => $connector->split_by_department ? 'Operations' : '',
                'description' => "{$meta['name']} ({$period})",
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        $totalDebits = round($totalDebits, 2);
        $totalCredits = round($totalCredits, 2);

        return [
            'period' => $period,
            'lines' => $lines,
            'total_debits' => $totalDebits,
            'total_credits' => $totalCredits,
            'balanced' => abs($totalDebits - $totalCredits) < 0.01,
        ];
    }

    public function downloadSample(ErpConnector $connector, string $format, User $by): StreamedResponse
    {
        $journal = $this->sampleJournal($connector);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $connector->name));

        ErpJournalLog::create([
            'erp_connector_id' => $connector->id,
            'action' => 'export',
            'format' => $format,
            'status' => $journal['balanced'] ? 'success' : 'failed',
            'total_debits' => $journal['total_debits'],
            'total_credits' => $journal['total_credits'],
            'response_message' => "Generated sample {$format} journal for {$connector->providerLabel()}",
            'triggered_by' => $by->id,
        ]);

        if ($format === 'xml' || ($format === 'auto' && $connector->provider === 'tally')) {
            return $this->streamTallyXml("{$slug}-{$journal['period']}.xml", $journal);
        }
        if ($format === 'json') {
            return response()->streamDownload(function () use ($connector, $journal) {
                echo json_encode([
                    'connector' => $connector->name,
                    'provider' => $connector->provider,
                    'currency' => 'ZMW',
                    'journal' => $journal,
                ], JSON_PRETTY_PRINT);
            }, "{$slug}-{$journal['period']}.json", ['Content-Type' => 'application/json']);
        }

        return $this->streamProviderCsv("{$slug}-{$journal['period']}.csv", $connector->provider, $journal);
    }

    /** Sends an HMAC-SHA256-signed JSON payload to the connector's configured webhook URL. */
    public function testWebhook(ErpConnector $connector, User $by): ErpJournalLog
    {
        $journal = $this->sampleJournal($connector);
        $payload = json_encode([
            'event' => 'payroll.journal.test',
            'connector' => $connector->name,
            'currency' => 'ZMW',
            'period' => $journal['period'],
            'balanced' => $journal['balanced'],
            'total_debits' => $journal['total_debits'],
            'total_credits' => $journal['total_credits'],
            'lines' => $journal['lines'],
            'sent_at' => now()->toIso8601String(),
        ]);

        $signature = $connector->webhook_secret
            ? hash_hmac('sha256', (string) $payload, (string) $connector->webhook_secret)
            : '';

        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-ZamSmart-Event' => 'payroll.journal.test',
                    'X-ZamSmart-Signature' => $signature,
                ])
                ->withBody((string) $payload, 'application/json')
                ->post((string) $connector->webhook_url);

            $ok = $response->successful();

            return ErpJournalLog::create([
                'erp_connector_id' => $connector->id,
                'action' => 'webhook_test',
                'format' => 'webhook',
                'status' => $ok ? 'success' : 'failed',
                'total_debits' => $journal['total_debits'],
                'total_credits' => $journal['total_credits'],
                'response_code' => $response->status(),
                'response_message' => substr((string) $response->body(), 0, 500) ?: ($ok ? 'OK' : 'HTTP error'),
                'triggered_by' => $by->id,
            ]);
        } catch (\Throwable $e) {
            return ErpJournalLog::create([
                'erp_connector_id' => $connector->id,
                'action' => 'webhook_test',
                'format' => 'webhook',
                'status' => 'failed',
                'total_debits' => $journal['total_debits'],
                'total_credits' => $journal['total_credits'],
                'response_code' => null,
                'response_message' => $e->getMessage(),
                'triggered_by' => $by->id,
            ]);
        }
    }

    private function streamProviderCsv(string $filename, string $provider, array $journal): StreamedResponse
    {
        return response()->streamDownload(function () use ($provider, $journal) {
            $out = fopen('php://output', 'w');

            $header = match ($provider) {
                'xero' => ['*Narration', '*Date', '*Description', '*AccountCode', '*TaxType', '*Amount', 'TrackingOption1'],
                'quickbooks' => ['JournalNo', 'JournalDate', 'Memo', 'Account', 'Debits', 'Credits', 'Class'],
                'sage_pastel' => ['Period', 'Date', 'Reference', 'Account', 'Description', 'Amount', 'D/C', 'CostCentre'],
                default => ['Date', 'Reference', 'AccountCode', 'AccountName', 'Description', 'Department', 'Debit', 'Credit'],
            };
            fputcsv($out, $header);

            foreach ($journal['lines'] as $l) {
                $row = match ($provider) {
                    'xero' => [
                        "Payroll {$journal['period']}",
                        $l['date'],
                        $l['description'],
                        $l['account_code'],
                        'No Tax',
                        $l['debit'] > 0 ? number_format($l['debit'], 2, '.', '') : '-'.number_format($l['credit'], 2, '.', ''),
                        $l['department'],
                    ],
                    'quickbooks' => [
                        $l['reference'],
                        $l['date'],
                        $l['description'],
                        "{$l['account_code']} {$l['account_name']}",
                        $l['debit'] > 0 ? number_format($l['debit'], 2, '.', '') : '',
                        $l['credit'] > 0 ? number_format($l['credit'], 2, '.', '') : '',
                        $l['department'],
                    ],
                    'sage_pastel' => [
                        $journal['period'],
                        $l['date'],
                        $l['reference'],
                        $l['account_code'],
                        $l['description'],
                        number_format($l['debit'] > 0 ? $l['debit'] : $l['credit'], 2, '.', ''),
                        $l['debit'] > 0 ? 'D' : 'C',
                        $l['department'],
                    ],
                    default => [
                        $l['date'],
                        $l['reference'],
                        $l['account_code'],
                        $l['account_name'],
                        $l['description'],
                        $l['department'],
                        number_format($l['debit'], 2, '.', ''),
                        number_format($l['credit'], 2, '.', ''),
                    ],
                };
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function streamTallyXml(string $filename, array $journal): StreamedResponse
    {
        return response()->streamDownload(function () use ($journal) {
            $xml = new \SimpleXMLElement('<ENVELOPE/>');
            $header = $xml->addChild('HEADER');
            $header->addChild('TALLYREQUEST', 'Import Data');
            $body = $xml->addChild('BODY');
            $importData = $body->addChild('IMPORTDATA');
            $reqData = $importData->addChild('REQUESTDATA');
            $msg = $reqData->addChild('TALLYMESSAGE');
            $voucher = $msg->addChild('VOUCHER');
            $voucher->addAttribute('VCHTYPE', 'Journal');
            $voucher->addAttribute('ACTION', 'Create');
            $voucher->addChild('DATE', str_replace('-', '', $journal['lines'][0]['date'] ?? now()->toDateString()));
            $voucher->addChild('NARRATION', "ZamSmart Payroll Journal {$journal['period']}");

            foreach ($journal['lines'] as $l) {
                $entry = $voucher->addChild('ALLLEDGERENTRIES.LIST');
                $entry->addChild('LEDGERNAME', htmlspecialchars($l['account_name']));
                $entry->addChild('ISDEEMEDPOSITIVE', $l['debit'] > 0 ? 'Yes' : 'No');
                $amt = $l['debit'] > 0 ? -1 * $l['debit'] : $l['credit'];
                $entry->addChild('AMOUNT', number_format($amt, 2, '.', ''));
            }

            echo $xml->asXML();
        }, $filename, ['Content-Type' => 'application/xml']);
    }
}
