<?php

namespace App\Http\Controllers;

use App\Models\EmployeeContract;
use App\Models\StatutoryRuleVersion;
use App\Services\Payroll\PayrollCalculatorService;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reverse-calculates the exact Gross Basic Salary needed to achieve a target
 * monthly Net Pay (take-home) under active Zambian PAYE, NAPSA & NHIMA rules.
 */
class GrossUpCalculatorController extends Controller
{
    public function index(): View
    {
        $rules = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $company = Tenant::company();

        return view('admin.payroll.gross-up', compact('rules', 'company'));
    }

    public function calculate(Request $request, PayrollCalculatorService $calculator): JsonResponse
    {
        $data = $request->validate([
            'target_net' => ['required', 'numeric', 'min:100', 'max:5000000'],
            'taxable_allowances' => ['nullable', 'numeric', 'min:0', 'max:2000000'],
            'non_taxable_allowances' => ['nullable', 'numeric', 'min:0', 'max:2000000'],
            'napsa_exempt' => ['nullable', 'boolean'],
        ]);

        $rules = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $company = Tenant::company();
        abort_unless($rules && $company, 422, 'No active statutory rule version found.');

        $targetNet = (float) $data['target_net'];
        $taxableAllow = (float) ($data['taxable_allowances'] ?? 0);
        $nonTaxableAllow = (float) ($data['non_taxable_allowances'] ?? 0);
        $napsaExempt = (bool) ($data['napsa_exempt'] ?? false);

        $runCalc = function (float $basic) use ($calculator, $rules, $company, $taxableAllow, $nonTaxableAllow, $napsaExempt): array {
            $contract = new EmployeeContract([
                'basic_salary' => $basic,
                'housing_allowance' => 0,
                'transport_allowance' => 0,
                'other_taxable_allowances' => $taxableAllow,
                'non_taxable_allowances' => $nonTaxableAllow,
                'contract_type' => 'permanent',
                'gratuity_rate' => 0,
            ]);

            return $calculator->calculate($contract, $rules, $company, [
                'working_days_in_month' => 22,
                'unpaid_leave_days' => 0,
                'napsa_exempt' => $napsaExempt,
            ]);
        };

        // Binary search exact basic salary to achieve target net pay (to within K0.01)
        $low = 0.0;
        $high = max($targetNet * 2.5, 50000.0);
        while ($runCalc($high)['net_pay'] < $targetNet && $high < 20000000.0) {
            $high *= 2.0;
        }

        $best = $runCalc($high);
        $bestBasic = $high;
        for ($i = 0; $i < 60; $i++) {
            $mid = round(($low + $high) / 2, 2);
            $res = $runCalc($mid);
            $net = (float) $res['net_pay'];
            $best = $res;
            $bestBasic = $mid;
            if (abs($net - $targetNet) < 0.01) {
                break;
            }
            if ($net < $targetNet) {
                $low = $mid;
            } else {
                $high = $mid;
            }
        }

        $gross = (float) $best['gross_pay'];
        $napsaEr = (float) $best['napsa_employer'];
        $nhimaEr = (float) $best['nhima_employer'];
        $sdlEr = (float) $best['sdl_employer'];
        $wcfcbEr = (float) $best['wcfcb_employer'];
        $totalEmployerCost = round($gross + $napsaEr + $nhimaEr + $sdlEr + $wcfcbEr, 2);

        return response()->json([
            'target_net' => round($targetNet, 2),
            'basic_salary' => round($bestBasic, 2),
            'taxable_allowances' => round($taxableAllow, 2),
            'non_taxable_allowances' => round($nonTaxableAllow, 2),
            'gross_pay' => round($gross, 2),
            'taxable_pay' => round((float) $best['taxable_pay'], 2),
            'paye' => round((float) $best['paye'], 2),
            'napsa_employee' => round((float) $best['napsa_employee'], 2),
            'napsa_employer' => round($napsaEr, 2),
            'nhima_employee' => round((float) $best['nhima_employee'], 2),
            'nhima_employer' => round($nhimaEr, 2),
            'sdl_employer' => round($sdlEr, 2),
            'wcfcb_employer' => round($wcfcbEr, 2),
            'total_deductions' => round((float) $best['total_deductions'], 2),
            'net_pay' => round((float) $best['net_pay'], 2),
            'total_cost_to_company' => $totalEmployerCost,
            'effective_tax_rate' => $gross > 0 ? round(((float) $best['paye'] / $gross) * 100, 1) : 0.0,
            'napsa_exempt' => $napsaExempt,
            'rule_name' => $rules->name,
        ]);
    }
}
