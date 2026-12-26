<?php

namespace App\Services;

use App\Mail\ContractReadyMail;
use App\Models\ActivityLog;
use App\Models\ContractDocument;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Builds written contracts of employment (Employment Code Act No. 3 of 2019), sends them to the
 * employee's portal for electronic acceptance and tracks the Labour Commissioner notice.
 */
class ContractDocumentService
{
    public function draftFor(Employee $employee, User $by): ContractDocument
    {
        $employee->loadMissing('activeContract');
        $contract = $employee->activeContract;
        $company = Tenant::company();
        $defaults = config('eca.defaults');

        $doc = ContractDocument::create([
            'employee_id' => $employee->id,
            'status' => 'draft',
            'created_by' => $by->id,
            'particulars' => [
                'employer' => ['name' => $company->name, 'address' => $company->address, 'tpin' => $company->tpin],
                'employee' => [
                    'full_name' => $employee->full_name, 'nrc' => $employee->nrc_number, 'address' => null,
                    'phone' => $employee->whatsapp_phone, 'email' => $employee->email,
                ],
                'job' => [
                    'title' => $employee->job_title, 'department' => $employee->department, 'duties' => null,
                    'place_of_work' => $company->address, 'reports_to' => null,
                ],
                'term' => [
                    'contract_type' => $contract?->contract_type ?? 'permanent',
                    'start_date' => ($contract?->start_date ?? $employee->hire_date)?->toDateString(),
                    'end_date' => $contract?->end_date?->toDateString(),
                    'probation_months' => $defaults['probation_months'],
                ],
                'pay' => [
                    'currency' => $contract?->currency ?? 'ZMW',
                    'basic_salary' => $contract ? (float) $contract->basic_salary : null,
                    'housing_allowance' => $contract ? (float) $contract->housing_allowance : 0,
                    'transport_allowance' => $contract ? (float) $contract->transport_allowance : 0,
                    'other_allowances' => $contract ? (float) $contract->other_taxable_allowances + (float) $contract->non_taxable_allowances : 0,
                    'pay_day' => $company->pay_day ? "The {$this->ordinal((int) $company->pay_day)} of each month" : 'Monthly',
                    'payment_method' => match ($employee->payment_method) { 'mobile_money' => 'Mobile money', 'cash' => 'Cash', default => 'Bank transfer' },
                    'gratuity_percent' => $contract && (float) $contract->gratuity_rate > 0 ? round((float) $contract->gratuity_rate * 100, 2) : ($contract?->contract_type === 'fixed_term' ? $defaults['gratuity_percent'] : null),
                ],
                'hours' => ['hours_per_week' => $defaults['hours_per_week'], 'days' => $defaults['days'], 'overtime' => 'Paid at the rates set by law for work beyond normal hours, when agreed in advance.'],
                'leave' => [
                    'annual_days_per_month' => $defaults['annual_days_per_month'],
                    'other' => $this->leaveSummary(),
                ],
                'notice' => ['notice_days' => $defaults['notice_days']],
                'other' => ['benefits' => null, 'terms' => 'The employee agrees to follow the employer\'s policies and disciplinary code as updated from time to time.'],
                'signatory' => ['name' => $by->name, 'title' => $by->job_title ?? $by->roleLabel()],
            ],
        ]);

        ActivityLog::record('people', "Started a written contract for {$employee->full_name}", route('contracts.edit', $doc));

        return $doc;
    }

    /** @param array<string, mixed> $particulars */
    public function update(ContractDocument $doc, array $particulars): void
    {
        if (! $doc->isEditable()) {
            throw new RuntimeException('Only a draft contract can be changed. Withdraw it and start a new one.');
        }

        $doc->update(['particulars' => array_replace_recursive($doc->particulars ?? [], $particulars)]);
    }

    /**
     * @return array{missing: array<int, string>, warnings: array<int, string>}
     */
    public function checklist(ContractDocument $doc): array
    {
        $missing = [];
        foreach (config('eca.particulars') as $path => $label) {
            $value = $doc->get($path);
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $label;
            }
        }

        $warnings = [];
        $type = $doc->get('term.contract_type');
        if ($type === 'fixed_term' && ! $doc->get('term.end_date')) {
            $missing[] = 'End date of the fixed term';
        }
        if ($type === 'fixed_term' && (float) $doc->get('pay.gratuity_percent') < config('eca.min_gratuity_percent')) {
            $warnings[] = 'Fixed-term contracts should give gratuity of at least '.config('eca.min_gratuity_percent').'% of basic pay earned.';
        }
        if ((int) $doc->get('term.probation_months') > config('eca.max_probation_months')) {
            $warnings[] = 'Probation is longer than '.config('eca.max_probation_months').' months.';
        }
        if ((int) $doc->get('notice.notice_days') < config('eca.min_notice_days')) {
            $warnings[] = 'Notice is shorter than '.config('eca.min_notice_days').' days.';
        }
        if ((float) $doc->get('hours.hours_per_week') > 48) {
            $warnings[] = 'Normal hours are above 48 a week.';
        }

        $rules = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $resolved = $doc->employee
            ? \App\Support\StatutoryWageSchedule::resolveFloor($doc->employee, $rules, \App\Models\CbaWageScale::effectiveOn(now())->get())
            : null;
        $floor = (float) ($resolved['monthly'] ?? 0);
        $floorLabel = $resolved['label'] ?? '';
        if ($doc->get('pay.currency') === 'USD') {
            if ($floor > 0) {
                $warnings[] = 'Pay is in US dollars: check that it stays above the minimum wage of K'.number_format($floor, 2).' at the exchange rate on each pay day.';
            }
        } elseif ($floor > 0 && (float) $doc->get('pay.basic_salary') < $floor) {
            $warnings[] = 'Basic pay is below the minimum wage of K'.number_format($floor, 2)." ({$floorLabel}).";
        }

        return ['missing' => $missing, 'warnings' => $warnings];
    }

    public function send(ContractDocument $doc, User $by): void
    {
        if (! $doc->isEditable()) {
            throw new RuntimeException('This contract has already been sent.');
        }
        if ($missing = $this->checklist($doc)['missing']) {
            throw new RuntimeException('Fill in before sending: '.implode(', ', $missing).'.');
        }
        $employee = $doc->employee;
        if (! $employee->user_id) {
            throw new RuntimeException("{$employee->first_name} has no portal login yet, so cannot sign online. Give them a login from the employee page first.");
        }

        // Only one contract waiting for signature at a time.
        ContractDocument::where('employee_id', $employee->id)->where('status', 'sent')->whereKeyNot($doc->id)
            ->update(['status' => 'void']);

        $doc->update(['status' => 'sent', 'sent_at' => now()]);
        $this->renderPdf($doc);

        if ($employee->user?->email) {
            Mail::to($employee->user->email)->queue((new ContractReadyMail($doc->fresh(), Tenant::company()->name))->fromCompany($doc->company_profile_id));
        }
        ActivityLog::record('people', "Sent a written contract to {$employee->full_name} for signature", route('contracts.edit', $doc));
    }

    public function accept(ContractDocument $doc, User $user, string $typedName, ?string $ip, ?string $userAgent): void
    {
        $this->ensureSentTo($doc, $user);

        if ($this->normalise($typedName) !== $this->normalise((string) $doc->get('employee.full_name'))) {
            throw new RuntimeException('Type your full name exactly as it appears on the contract.');
        }

        $doc->update([
            'status' => 'accepted',
            'accepted_at' => now(),
            'accepted_name' => trim($typedName),
            'accepted_ip' => $ip,
            'accepted_user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            'commissioner_notice_due' => $this->commissionerDueDate($doc),
        ]);
        $this->renderPdf($doc->fresh());
        ActivityLog::record('people', "{$doc->employee->full_name} signed their written contract", route('contracts.edit', $doc));
    }

    public function decline(ContractDocument $doc, User $user, string $reason): void
    {
        $this->ensureSentTo($doc, $user);
        $doc->update(['status' => 'declined', 'declined_reason' => $reason]);
        ActivityLog::record('people', "{$doc->employee->full_name} declined their written contract", route('contracts.edit', $doc));
    }

    public function void(ContractDocument $doc): void
    {
        if (! in_array($doc->status, ['draft', 'sent'], true)) {
            throw new RuntimeException('A signed or declined contract stays on file and cannot be withdrawn.');
        }
        $doc->update(['status' => 'void']);
    }

    public function markCommissionerNotified(ContractDocument $doc, string $date, ?string $reference): void
    {
        if ($doc->status !== 'accepted') {
            throw new RuntimeException('Only signed contracts are reported to the Labour Commissioner.');
        }
        $doc->update(['commissioner_notified_at' => $date, 'commissioner_reference' => $reference]);
    }

    public function renderPdf(ContractDocument $doc): string
    {
        $doc->loadMissing('employee');
        $path = Tenant::company()?->storagePath("contracts/contract-{$doc->id}.pdf") ?? "contracts/contract-{$doc->id}.pdf";
        $pdf = Pdf::loadView('pdf.contract', ['doc' => $doc, 'p' => $doc->particulars])->setPaper('a4');
        Storage::disk()->put($path, $pdf->output());
        $doc->forceFill(['pdf_path' => $path])->save();

        return $path;
    }

    /** Contracts of six months or more (and open-ended ones) are notified within 30 days of signing. */
    private function commissionerDueDate(ContractDocument $doc): ?string
    {
        $start = Carbon::parse($doc->get('term.start_date') ?? now());
        $end = $doc->get('term.end_date') ? Carbon::parse($doc->get('term.end_date')) : null;
        $type = $doc->get('term.contract_type');

        $long = $type === 'permanent' || ($end && $start->diffInMonths($end) >= config('eca.commissioner_notice_min_months'));

        return $long ? now()->addDays(config('eca.commissioner_notice_days'))->toDateString() : null;
    }

    private function ensureSentTo(ContractDocument $doc, User $user): void
    {
        if ($doc->status !== 'sent') {
            throw new RuntimeException('This contract is not waiting for your signature.');
        }
        if ($doc->employee?->user_id !== $user->id) {
            abort(404);
        }
    }

    private function normalise(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }

    private function leaveSummary(): string
    {
        return LeaveType::forCompany()
            ->reject(fn (LeaveType $t) => $t->accrues)
            ->map(fn (LeaveType $t) => $t->name.($t->days_per_year !== null ? ' ('.rtrim(rtrim(number_format($t->days_per_year, 1), '0'), '.').' days a year'.($t->is_paid ? ', paid' : ', unpaid').')' : ($t->is_paid ? '' : ' (unpaid)')))
            ->implode('; ').'.';
    }

    private function ordinal(int $n): string
    {
        $suffix = (in_array($n % 100, [11, 12, 13], true)) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');

        return $n.$suffix;
    }

    /** Sections of the builder form: path => [label, type, hint]. */
    public static function form(): array
    {
        return [
            'Parties' => [
                'employer.name' => ['Employer name', 'text'],
                'employer.address' => ['Employer address', 'textarea'],
                'employee.full_name' => ['Employee full name', 'text'],
                'employee.nrc' => ['Employee NRC number', 'text'],
                'employee.address' => ['Employee residential address', 'textarea'],
            ],
            'Job' => [
                'job.title' => ['Job title', 'text'],
                'job.department' => ['Department', 'text'],
                'job.reports_to' => ['Reports to', 'text'],
                'job.place_of_work' => ['Place of work', 'text'],
                'job.duties' => ['Main duties', 'textarea', 'A short list is enough; the employer may assign other reasonable duties.'],
            ],
            'Term' => [
                'term.contract_type' => ['Type of contract', 'contract_type'],
                'term.start_date' => ['Start date', 'date'],
                'term.end_date' => ['End date (fixed term only)', 'date'],
                'term.probation_months' => ['Probation (months)', 'number', 'Up to '.config('eca.max_probation_months').' months.'],
            ],
            'Pay' => [
                'pay.basic_salary' => ['Basic pay per month (K)', 'money'],
                'pay.housing_allowance' => ['Housing allowance (K)', 'money'],
                'pay.transport_allowance' => ['Transport allowance (K)', 'money'],
                'pay.other_allowances' => ['Other allowances (K)', 'money'],
                'pay.gratuity_percent' => ['Gratuity (% of basic, fixed term)', 'number'],
                'pay.pay_day' => ['When pay is made', 'text'],
                'pay.payment_method' => ['How pay is made', 'text'],
            ],
            'Hours & leave' => [
                'hours.hours_per_week' => ['Normal hours per week', 'number'],
                'hours.days' => ['Working days', 'text'],
                'hours.overtime' => ['Overtime', 'textarea'],
                'leave.annual_days_per_month' => ['Annual leave (days per month worked)', 'number'],
                'leave.other' => ['Other leave', 'textarea'],
            ],
            'Ending & other terms' => [
                'notice.notice_days' => ['Notice period (days)', 'number'],
                'other.benefits' => ['Other benefits', 'textarea'],
                'other.terms' => ['Other terms', 'textarea'],
                'signatory.name' => ['Signing for the employer', 'text'],
                'signatory.title' => ['Their position', 'text'],
            ],
        ];
    }

    /** Flattened validation rules for the builder form. */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::form() as $fields) {
            foreach ($fields as $path => [$label, $type]) {
                $rules['p.'.$path] = match ($type) {
                    'money' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
                    'number' => ['nullable', 'numeric', 'min:0', 'max:1000'],
                    'date' => ['nullable', 'date'],
                    'contract_type' => ['required', 'in:'.implode(',', array_keys(ContractDocument::CONTRACT_TYPES))],
                    'textarea' => ['nullable', 'string', 'max:3000'],
                    default => ['nullable', 'string', 'max:255'],
                };
            }
        }

        return $rules;
    }

    /** Turns the validated "p.a.b" input into a nested array. */
    public static function undot(array $input): array
    {
        $nested = [];
        foreach (Arr::dot($input) as $path => $value) {
            Arr::set($nested, $path, $value);
        }

        return $nested;
    }
}
