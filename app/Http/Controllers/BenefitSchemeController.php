<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BenefitScheme;
use App\Models\Employee;
use App\Models\EmployeeBenefitEnrollment;
use App\Models\PayrollItemBenefit;
use App\Models\PayrollRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Employer Health Insurance & Private Pension schemes (free for all plans).
 * Mandatory NAPSA and NHIMA remain automatic statutory deductions on every run.
 */
class BenefitSchemeController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.benefits', [
            'schemes' => BenefitScheme::withCount(['enrollments' => fn ($q) => $q->where('is_active', true)])
                ->orderByDesc('is_active')
                ->orderBy('type')
                ->orderBy('name')
                ->get(),
            'quickProviders' => BenefitScheme::QUICK_PROVIDERS,
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'staff_no', 'first_name', 'last_name']),
            'enrollments' => EmployeeBenefitEnrollment::with('employee:id,staff_no,first_name,last_name', 'scheme:id,name,type')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateScheme($request);
        $scheme = BenefitScheme::create($data);

        ActivityLog::record('settings', "Added {$scheme->typeLabel()} scheme: {$scheme->name}", route('settings.benefits.index'));

        return back()->with('success', "Scheme '{$scheme->name}' added.");
    }

    public function quickAdd(Request $request): RedirectResponse
    {
        $index = (int) $request->input('provider_index', -1);
        $preset = BenefitScheme::QUICK_PROVIDERS[$index] ?? null;
        abort_unless($preset, 404);

        $scheme = BenefitScheme::firstOrCreate(
            ['name' => $preset['name'], 'type' => $preset['type']],
            [
                ...$preset,
                'tax_deductible' => false,
                'zra_approved_confirmed' => false,
                'requires_consent' => true,
                'is_active' => true,
            ],
        );

        return back()->with('success', "Scheme '{$scheme->name}' is ready. Review rates and enroll employees below.");
    }

    public function toggle(BenefitScheme $benefitScheme): RedirectResponse
    {
        $benefitScheme->update(['is_active' => ! $benefitScheme->is_active]);

        return back()->with('success', "Scheme '{$benefitScheme->name}' ".($benefitScheme->is_active ? 'activated' : 'archived').'.');
    }

    public function enroll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'benefit_scheme_id' => ['required', 'integer', Rule::exists('benefit_schemes', 'id')],
            'member_number' => ['nullable', 'string', 'max:80'],
            'employee_override_rate' => ['nullable', 'numeric', 'min:0'],
            'employer_override_rate' => ['nullable', 'numeric', 'min:0'],
            'consent_signed' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $scheme = BenefitScheme::findOrFail($data['benefit_scheme_id']);

        EmployeeBenefitEnrollment::updateOrCreate(
            ['employee_id' => $employee->id, 'benefit_scheme_id' => $scheme->id],
            [
                'member_number' => $data['member_number'] ?? null,
                'employee_override_rate' => $data['employee_override_rate'] !== '' && $data['employee_override_rate'] !== null ? (float) $data['employee_override_rate'] : null,
                'employer_override_rate' => $data['employer_override_rate'] !== '' && $data['employer_override_rate'] !== null ? (float) $data['employer_override_rate'] : null,
                'consent_signed' => $request->boolean('consent_signed'),
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'is_active' => true,
            ],
        );

        return back()->with('success', "{$employee->full_name} enrolled in {$scheme->name}.");
    }

    public function unenroll(EmployeeBenefitEnrollment $enrollment): RedirectResponse
    {
        $enrollment->update(['is_active' => false]);

        return back()->with('success', 'Enrollment deactivated.');
    }

    public function exportRemittance(PayrollRun $payrollRun, BenefitScheme $benefitScheme): StreamedResponse
    {
        $rows = PayrollItemBenefit::with('payrollItem.employee')
            ->where('benefit_scheme_id', $benefitScheme->id)
            ->whereHas('payrollItem', fn ($q) => $q->where('payroll_run_id', $payrollRun->id))
            ->get();

        $filename = 'Remittance-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $benefitScheme->name).'-'.$payrollRun->period.'.csv';

        return response()->streamDownload(function () use ($rows, $benefitScheme, $payrollRun) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Scheme', $benefitScheme->name, 'Provider', $benefitScheme->provider_name, 'Policy No', $benefitScheme->policy_number, 'Period', $payrollRun->period]);
            fputcsv($out, ['Staff No', 'Full Name', 'NRC', 'Member No', 'Employee Share (ZMW)', 'Employer Share (ZMW)', 'Total to Remit (ZMW)']);

            $totEmp = 0;
            $totEr = 0;
            foreach ($rows as $row) {
                $emp = $row->payrollItem?->employee;
                $eAmt = (float) $row->employee_amount;
                $erAmt = (float) $row->employer_amount;
                $totEmp += $eAmt;
                $totEr += $erAmt;
                fputcsv($out, [
                    $emp?->staff_no,
                    $emp?->full_name,
                    $emp?->nrc_number,
                    $row->member_number,
                    number_format($eAmt, 2, '.', ''),
                    number_format($erAmt, 2, '.', ''),
                    number_format($eAmt + $erAmt, 2, '.', ''),
                ]);
            }

            fputcsv($out, ['', 'TOTAL', '', '', number_format($totEmp, 2, '.', ''), number_format($totEr, 2, '.', ''), number_format($totEmp + $totEr, 2, '.', '')]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateScheme(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(BenefitScheme::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'provider_name' => ['nullable', 'string', 'max:120'],
            'policy_number' => ['nullable', 'string', 'max:80'],
            'calculation_type' => ['required', Rule::in(array_keys(BenefitScheme::CALCULATION_TYPES))],
            'employee_rate' => ['required', 'numeric', 'min:0'],
            'employer_rate' => ['nullable', 'numeric', 'min:0'],
            'monthly_ceiling' => ['nullable', 'numeric', 'min:0'],
            'tax_deductible' => ['nullable', 'boolean'],
            'zra_approved_confirmed' => ['nullable', 'boolean'],
            'requires_consent' => ['nullable', 'boolean'],
        ]);

        // Pre-tax reduction is ONLY allowed if the employer explicitly confirms ZRA approval.
        $zraConfirmed = $request->boolean('zra_approved_confirmed');
        $taxDeductible = $data['type'] === 'pension' && $request->boolean('tax_deductible') && $zraConfirmed;

        return [
            'type' => $data['type'],
            'name' => trim($data['name']),
            'provider_name' => ! empty($data['provider_name']) ? trim($data['provider_name']) : null,
            'policy_number' => ! empty($data['policy_number']) ? trim($data['policy_number']) : null,
            'calculation_type' => $data['calculation_type'],
            'employee_rate' => (float) $data['employee_rate'],
            'employer_rate' => (float) ($data['employer_rate'] ?? 0),
            'monthly_ceiling' => isset($data['monthly_ceiling']) && $data['monthly_ceiling'] !== '' ? (float) $data['monthly_ceiling'] : null,
            'tax_deductible' => $taxDeductible,
            'zra_approved_confirmed' => $zraConfirmed,
            'requires_consent' => $request->boolean('requires_consent'),
            'is_active' => true,
        ];
    }
}
