<?php

namespace App\Services\Payroll;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Support\PaymentDetails;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bank and mobile-money payout files for a locked run, one file per channel, checked first.
 * Layouts live in config/payment_layouts.php.
 */
class PaymentFileService
{
    public function __construct(private readonly StatutoryExportService $exports) {}

    /** @return array<string, array> */
    public function layouts(): array
    {
        return config('payment_layouts');
    }

    /**
     * Who is paid through which channel, and anything that would make their payment fail.
     *
     * @return array{channels: array{bank: int, airtel: int, mtn: int, zamtel: int, other_mobile: int, cash: int}, totals: array<string, float>, problems: list<array{item: PayrollItem, problems: list<string>}>}
     */
    public function check(PayrollRun $run, ?string $bankLayout = null): array
    {
        $requireSort = (bool) ($this->layouts()[$bankLayout]['requires_sort_code'] ?? false);
        $channels = ['bank' => 0, 'airtel' => 0, 'mtn' => 0, 'zamtel' => 0, 'other_mobile' => 0, 'cash' => 0];
        $totals = array_fill_keys(array_keys($channels), 0.0);
        $problems = [];

        foreach ($this->payable($run) as $item) {
            $e = $item->employee;
            $channel = $this->channelOf($item);
            $channels[$channel]++;
            $totals[$channel] += (float) $item->net_pay;

            $found = PaymentDetails::problems($e->payment_method, $e->bank_name, $e->bank_account_no, $e->bank_sort_code, $requireSort);
            if ($found) {
                $problems[] = ['item' => $item, 'problems' => $found];
            }
        }

        return ['channels' => $channels, 'totals' => array_map(fn ($t) => round($t, 2), $totals), 'problems' => $problems];
    }

    public function download(PayrollRun $run, string $layoutKey, string $format): StreamedResponse
    {
        $layout = $this->layouts()[$layoutKey] ?? abort(404, 'Unknown payout layout.');
        $items = $this->payable($run)->filter(fn (PayrollItem $item) => $this->belongsTo($item, $layout))->values();

        $reference = mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9 ]/', '', $run->company->name), 0, 12)).' SAL '.$run->period
            .($run->isOffCycle() ? ' '.$run->sequence : '');
        $columns = array_map(fn ($c) => [$c[0], $c[1] === 'amount' ? StatutoryExportService::MONEY : StatutoryExportService::TEXT], $layout['columns']);
        $rows = $items->map(fn (PayrollItem $item) => array_map(fn ($c) => $this->value($item, $c[1], $reference), $layout['columns']))->all();

        $suffix = $run->isOffCycle() ? "_{$run->run_type}_{$run->sequence}" : '';

        return $this->exports->streamTable("Payout_{$layoutKey}_{$run->period}{$suffix}", $columns, $rows, $format);
    }

    /** @return Collection<int, PayrollItem> */
    private function payable(PayrollRun $run): Collection
    {
        return $run->items()->with('employee')->where('net_pay', '>', 0)->get()->sortBy(fn ($i) => $i->employee->full_name)->values();
    }

    private function channelOf(PayrollItem $item): string
    {
        $e = $item->employee;

        return match ($e->payment_method) {
            'cash' => 'cash',
            'mobile_money' => PaymentDetails::providerForNumber($e->bank_account_no) ?? PaymentDetails::providerFromName($e->bank_name) ?? 'other_mobile',
            default => 'bank',
        };
    }

    private function belongsTo(PayrollItem $item, array $layout): bool
    {
        $channel = $this->channelOf($item);

        return match ($layout['channel']) {
            'all' => $channel !== 'cash',
            'bank' => $channel === 'bank',
            'mobile_money' => $channel === ($layout['provider'] ?? null),
            default => false,
        };
    }

    private function value(PayrollItem $item, string $field, string $reference): mixed
    {
        $e = $item->employee;
        $local = PaymentDetails::normalizeMobile($e->bank_account_no);

        return match ($field) {
            'staff_no' => $e->staff_no,
            'name' => mb_substr($e->full_name, 0, 35),
            'method' => strtoupper((string) $e->payment_method),
            'bank' => $e->bank_name,
            'branch' => $e->bank_branch,
            'sort_code' => $e->bank_sort_code,
            'account' => $e->payment_method === 'mobile_money' ? ($local ?? $e->bank_account_no) : preg_replace('/[\s\-]/', '', (string) $e->bank_account_no),
            'msisdn' => $local ? PaymentDetails::msisdn($local) : $e->bank_account_no,
            'amount' => round((float) $item->net_pay, 2),
            'currency' => 'ZMW',
            'reference' => $reference,
            'narration' => mb_substr("Salary {$item->payrollRun->period} {$e->staff_no}", 0, 30),
            'email' => $e->email,
            default => null,
        };
    }
}
