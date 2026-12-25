<?php

namespace App\Services;

use App\Models\ContractorPayment;
use App\Models\PayrollItem;
use App\Models\StatutoryFiling;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Statutory returns calendar: what is owed to ZRA, NAPSA, NHIMA and WCFCB for each month (from locked
 * payroll runs and approved contractor payments), when it is due, and whether it was filed and paid.
 */
class ComplianceService
{
    public const MONTHLY = ['PAYE', 'NAPSA', 'NHIMA', 'SDL', 'WHT'];

    /**
     * @return Collection<int, array{period: string, agency: string, label: string, amount: float, due: Carbon, filing: ?StatutoryFiling, status: string}>
     */
    public function obligations(int $months = 6, ?Carbon $today = null): Collection
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $first = $today->copy()->startOfMonth()->subMonths($months - 1);
        $periods = [];
        for ($m = $first->copy(); $m->lte($today); $m->addMonth()) {
            $periods[] = $m->format('Y-m');
        }

        $payroll = PayrollItem::query()
            ->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_items.payroll_run_id')
            ->whereIn('payroll_runs.status', ['approved', 'paid'])
            ->whereIn('payroll_runs.period', $periods)
            ->selectRaw('payroll_runs.period as period,
                SUM(payroll_items.paye) as paye,
                SUM(payroll_items.napsa_employee + payroll_items.napsa_employer) as napsa,
                SUM(payroll_items.nhima_employee + payroll_items.nhima_employer) as nhima,
                SUM(payroll_items.sdl_employer) as sdl')
            ->groupBy('payroll_runs.period')
            ->get()
            ->keyBy('period');

        $wht = ContractorPayment::whereIn('status', ['approved', 'paid'])->whereIn('period', $periods)
            ->selectRaw('period, SUM(wht_amount) as total')->groupBy('period')->pluck('total', 'period');

        $filings = StatutoryFiling::query()->get()->keyBy(fn (StatutoryFiling $f) => "{$f->period}:{$f->agency}");

        $rows = collect();
        foreach ($periods as $period) {
            $amounts = [
                'PAYE' => (float) ($payroll[$period]->paye ?? 0),
                'NAPSA' => (float) ($payroll[$period]->napsa ?? 0),
                'NHIMA' => (float) ($payroll[$period]->nhima ?? 0),
                'SDL' => (float) ($payroll[$period]->sdl ?? 0),
                'WHT' => (float) ($wht[$period] ?? 0),
            ];
            foreach ($amounts as $agency => $amount) {
                $filing = $filings->get("{$period}:{$agency}");
                if ($amount <= 0 && ! $filing) {
                    continue;
                }
                $rows->push($this->row($period, $agency, round($amount, 2), $this->dueDate($period, $agency), $filing, $today));
            }
        }

        // WCFCB: yearly return of earnings for last year, due 31 March.
        $lastYear = $today->year - 1;
        $wcfcb = (float) PayrollItem::query()
            ->whereHas('payrollRun', fn ($q) => $q->where('period', 'like', "{$lastYear}-%")->whereIn('status', ['approved', 'paid']))
            ->sum('wcfcb_employer');
        $wcfcbFiling = $filings->get("{$lastYear}-00:WCFCB");
        if ($wcfcb > 0 || $wcfcbFiling) {
            $rows->push($this->row("{$lastYear}-00", 'WCFCB', round($wcfcb, 2),
                Carbon::parse($today->year.'-'.config('zambia.wcfcb_annual_due', '03-31')), $wcfcbFiling, $today));
        }

        return $rows->sortBy([fn ($a, $b) => ($a['status'] === 'done') <=> ($b['status'] === 'done'), fn ($a, $b) => $a['due'] <=> $b['due']])->values();
    }

    /** Overdue or due within $days, not yet paid. */
    public function needingAttention(int $days = 7, ?Carbon $today = null): Collection
    {
        return $this->obligations(6, $today)->filter(fn ($row) => in_array($row['status'], ['overdue', 'due_soon'], true));
    }

    public function dueDate(string $period, string $agency): Carbon
    {
        $days = StatutoryRuleVersion::activeForDate(Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString())?->filing_due_days
            ?? config('zambia.filing_due_days');
        $day = (int) ($days[$agency] ?? config("zambia.filing_due_days.{$agency}", 10));
        $next = Carbon::createFromFormat('Y-m', $period)->startOfMonth()->addMonthNoOverflow();

        return $next->day(min($day, $next->daysInMonth))->startOfDay();
    }

    /** @param array{filed_at?: ?string, paid_at?: ?string, amount_paid?: mixed, receipt_no?: ?string, notes?: ?string} $data */
    public function record(string $period, string $agency, array $data, User $by, ?UploadedFile $proof = null): StatutoryFiling
    {
        if (! in_array($agency, [...self::MONTHLY, 'WCFCB'], true)) {
            throw new RuntimeException('Unknown return.');
        }
        $row = $this->obligations(13)->first(fn ($r) => $r['period'] === $period && $r['agency'] === $agency);
        $due = $row['due'] ?? ($agency === 'WCFCB'
            ? Carbon::parse(((int) substr($period, 0, 4) + 1).'-'.config('zambia.wcfcb_annual_due'))
            : $this->dueDate($period, $agency));

        $filing = StatutoryFiling::firstOrNew(['period' => $period, 'agency' => $agency]);
        $filing->fill([
            'amount_due' => $row['amount'] ?? (float) $filing->amount_due,
            'due_date' => $due->toDateString(),
            'filed_at' => $data['filed_at'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
            'amount_paid' => isset($data['amount_paid']) && $data['amount_paid'] !== '' ? round((float) $data['amount_paid'], 2) : null,
            'receipt_no' => $data['receipt_no'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $by->id,
        ]);

        if ($proof) {
            $filing->proof_path = $proof->storeAs(
                \App\Support\Tenant::company()->storagePath('filings'),
                "{$period}-{$agency}-".now()->format('YmdHis').'.'.$proof->extension(),
                config('filesystems.default')
            );
        }
        $filing->save();

        return $filing;
    }

    private function row(string $period, string $agency, float $amount, Carbon $due, ?StatutoryFiling $filing, Carbon $today): array
    {
        $status = match (true) {
            (bool) $filing?->paid_at && (bool) $filing?->filed_at => 'done',
            $due->lt($today) => 'overdue',
            $due->diffInDays($today, true) <= 7 => 'due_soon',
            default => 'upcoming',
        };

        return [
            'period' => $period,
            'agency' => $agency,
            'label' => config("zambia.agencies.{$agency}.name", $agency),
            'body' => config("zambia.agencies.{$agency}.body"),
            'amount' => $amount,
            'due' => $due,
            'filing' => $filing,
            'status' => $status,
            'period_label' => str_ends_with($period, '-00') ? 'Year '.substr($period, 0, 4) : Carbon::createFromFormat('Y-m', $period)->format('M Y'),
        ];
    }
}
