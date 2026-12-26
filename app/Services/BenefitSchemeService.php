<?php

namespace App\Services;

use App\Models\BenefitScheme;
use App\Models\Employee;
use App\Models\EmployeeBenefitEnrollment;
use App\Models\EmployeeContract;
use App\Models\PayrollItem;
use App\Models\PayrollItemBenefit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Handles optional employer Health Insurance & Private Pension schemes alongside mandatory NAPSA/NHIMA.
 *
 * Per product rules:
 * - Employee share appears as a normal deduction line on the PDF payslip (NO employer share on payslip).
 * - Employer share is stored in payroll_item_benefits for total_employer_cost & provider remittance exports.
 * - Pre-tax reduction only applies when the employer explicitly confirms the scheme is ZRA-approved.
 */
class BenefitSchemeService
{
    /** @return Collection<int, EmployeeBenefitEnrollment> */
    public function activeEnrollments(Employee $employee, string $period): Collection
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return EmployeeBenefitEnrollment::with('scheme')
            ->where('employee_id', $employee->id)
            ->where('is_active', true)
            ->whereHas('scheme', fn ($q) => $q->where('is_active', true))
            ->get()
            ->filter(function (EmployeeBenefitEnrollment $e) use ($start, $end) {
                if ($e->start_date && $e->start_date->gt($end)) {
                    return false;
                }
                if ($e->end_date && $e->end_date->lt($start)) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    /**
     * Build employee-side deduction lines for the payroll calculator.
     *
     * @return array<int, array<string, mixed>>
     */
    public function payrollLines(Employee $employee, EmployeeContract $contract, string $period): array
    {
        $lines = [];
        $basic = (float) $contract->basic_salary;
        $approxGross = $basic + (float) $contract->housing_allowance + (float) $contract->transport_allowance
            + (float) $contract->other_taxable_allowances + (float) $contract->non_taxable_allowances;

        foreach ($this->activeEnrollments($employee, $period) as $enrollment) {
            $scheme = $enrollment->scheme;
            [$empAmount] = $scheme->calculateFor(
                $basic,
                $approxGross,
                $enrollment->employee_override_rate,
                $enrollment->employer_override_rate,
            );

            if ($empAmount <= 0) {
                continue;
            }

            $lines[] = [
                'pay_component_id' => null,
                'category' => 'deduction',
                'code' => 'BENEFIT_'.$scheme->id,
                'name' => $scheme->name,
                'calculation_type' => 'fixed',
                'rate' => $empAmount,
                'quantity' => 1,
                'is_taxable' => (bool) ($scheme->tax_deductible && $scheme->zra_approved_confirmed),
                'is_pro_rata' => false,
                'consent_signed' => $scheme->requires_consent ? (bool) $enrollment->consent_signed : true,
                'source' => 'benefit_scheme',
                'save_to_contract' => false,
                'notes' => $enrollment->member_number ? "Member #{$enrollment->member_number}" : $scheme->typeLabel(),
            ];
        }

        return $lines;
    }

    /**
     * Save frozen employee + employer benefit snapshot rows for remittance exports & employer cost totals.
     */
    public function syncItemSnapshot(PayrollItem $item, Employee $employee, string $period): void
    {
        $item->benefits()->delete();

        $basic = (float) $item->basic_salary;
        $gross = (float) $item->gross_pay;

        foreach ($this->activeEnrollments($employee, $period) as $enrollment) {
            $scheme = $enrollment->scheme;
            [$empAmount, $erAmount] = $scheme->calculateFor(
                $basic,
                $gross,
                $enrollment->employee_override_rate,
                $enrollment->employer_override_rate,
            );

            if ($empAmount <= 0 && $erAmount <= 0) {
                continue;
            }

            PayrollItemBenefit::create([
                'payroll_item_id' => $item->id,
                'benefit_scheme_id' => $scheme->id,
                'type' => $scheme->type,
                'scheme_name' => $scheme->name,
                'provider_name' => $scheme->provider_name,
                'member_number' => $enrollment->member_number,
                'employee_amount' => $empAmount,
                'employer_amount' => $erAmount,
                'tax_deductible' => (bool) ($scheme->tax_deductible && $scheme->zra_approved_confirmed),
                'consent_signed' => $scheme->requires_consent ? (bool) $enrollment->consent_signed : true,
            ]);
        }
    }
}
