<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Support\CompanyBrand;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Zambia Employment Code Act No. 3 of 2019 Exit & Final Settlement Calculator:
 * pro-rata final salary, accrued leave encashment, notice pay, fixed-term gratuity,
 * redundancy severance (2 months/year), less pending loan balances + printable PDF.
 */
class ExitSettlementController extends Controller
{
    public const REASONS = [
        'resignation' => 'Resignation',
        'end_of_contract' => 'End of Fixed-Term Contract',
        'redundancy' => 'Redundancy / Retrenchment',
        'retirement' => 'Retirement',
        'mutual_separation' => 'Mutual Separation',
        'dismissal' => 'Dismissal',
    ];

    public function index(Request $request): View
    {
        $employees = Employee::query()
            ->where('status', 'active')
            ->with('activeContract')
            ->orderBy('first_name')
            ->get();

        $selectedEmployeeId = (string) ($request->integer('employee_id') ?: ($employees->first()?->id ?? ''));
        $reasons = self::REASONS;

        return view('admin.employees.exit-settlement', compact('employees', 'reasons', 'selectedEmployeeId'));
    }

    public function calculate(Request $request): JsonResponse
    {
        $payload = $this->compute($request);

        return response()->json($payload);
    }

    public function pdf(Request $request): Response
    {
        $company = Tenant::company();
        $brand = CompanyBrand::for($company);
        $settlement = $this->compute($request);

        $filename = 'Final_Settlement_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $settlement['employee']['name']).'_'.$settlement['exit_date'].'.pdf';

        $pdf = Pdf::loadView('pdf.exit-settlement', compact('company', 'brand', 'settlement'))
            ->setPaper('a4');
        $emp = Employee::query()->find($settlement['employee']['id'] ?? null);
        \App\Support\PdfLock::apply($pdf, $emp);

        return $pdf->download($filename);
    }

    /** @return array<string, mixed> */
    private function compute(Request $request): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer'],
            'exit_date' => ['required', 'date'],
            'reason' => ['required', 'in:'.implode(',', array_keys(self::REASONS))],
            'notice_days' => ['nullable', 'integer', 'min:0', 'max:180'],
            'working_days_served' => ['nullable', 'integer', 'min:0', 'max:31'],
            'include_gratuity' => ['nullable', 'boolean'],
            'gratuity_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'include_severance' => ['nullable', 'boolean'],
        ]);

        $employee = Employee::query()
            ->where('company_profile_id', Tenant::id())
            ->with('activeContract')
            ->findOrFail($data['employee_id']);

        $company = Tenant::company();
        $contract = $employee->activeContract;
        $basic = (float) ($contract?->basic_salary ?? 0);
        $dailyDivisor = $employee->effectiveLeaveDailyDivisor($company);
        $dailyRate = round($basic / $dailyDivisor, 2);

        $hireDate = $employee->hire_date ? Carbon::parse($employee->hire_date) : Carbon::parse($data['exit_date']);
        $exitDate = Carbon::parse($data['exit_date']);
        $monthsServed = max(0, (int) $hireDate->diffInMonths($exitDate));
        $yearsServed = round($monthsServed / 12.0, 2);
        $completedYears = (int) floor($monthsServed / 12.0);

        $workingDaysServed = isset($data['working_days_served'])
            ? (int) $data['working_days_served']
            : min(22, max(0, (int) $exitDate->copy()->startOfMonth()->diffInWeekdays($exitDate->copy()->addDay())));
        $proRataSalary = round($dailyRate * $workingDaysServed, 2);

        $leaveDays = max(0.0, (float) $employee->annual_leave_balance);
        $leavePayout = round($leaveDays * $dailyRate, 2);

        $noticeDays = (int) ($data['notice_days'] ?? 0);
        $noticePay = round($noticeDays * $dailyRate, 2);

        // Fixed-term gratuity (uses explicit override, else contract rate if > 0, else 25% statutory default)
        $includeGratuity = (bool) ($data['include_gratuity'] ?? ($contract?->contract_type === 'fixed_term'));
        $rawContractRate = (float) ($contract?->gratuity_rate ?? 0);
        if (array_key_exists('gratuity_rate', $data) && $data['gratuity_rate'] !== null && $data['gratuity_rate'] !== '') {
            $gratuityRate = (float) $data['gratuity_rate'];
        } elseif ($rawContractRate > 0) {
            $gratuityRate = $rawContractRate;
        } else {
            $gratuityRate = 0.25;
        }
        if ($gratuityRate > 1) {
            $gratuityRate = $gratuityRate / 100.0;
        }
        $gratuity = $includeGratuity ? round(($basic * $monthsServed) * $gratuityRate, 2) : 0.0;

        // Redundancy severance under Employment Code Act No. 3 of 2019 (2 months' basic per completed year)
        $includeSeverance = (bool) ($data['include_severance'] ?? ($data['reason'] === 'redundancy'));
        $severance = $includeSeverance ? round($completedYears * ($basic * 2.0), 2) : 0.0;

        // Pending active loan balances
        $loanBalance = (float) EmployeeLoan::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['active', 'approved'])
            ->sum('balance');
        $loanBalance = round(max(0.0, $loanBalance), 2);

        $totalEarnings = round($proRataSalary + $leavePayout + $noticePay + $gratuity + $severance, 2);
        $netSettlement = round(max(0.0, $totalEarnings - $loanBalance), 2);

        return [
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->full_name,
                'staff_no' => $employee->staff_no,
                'nrc_number' => $employee->nrc_number,
                'job_title' => $employee->job_title,
                'department' => $employee->department,
                'hire_date' => $hireDate->format('Y-m-d'),
                'contract_type' => $contract?->contract_type ?? 'permanent',
            ],
            'exit_date' => $exitDate->format('Y-m-d'),
            'reason' => $data['reason'],
            'reason_label' => self::REASONS[$data['reason']],
            'basic_salary' => $basic,
            'daily_divisor' => $dailyDivisor,
            'daily_rate' => $dailyRate,
            'months_served' => $monthsServed,
            'years_served' => $yearsServed,
            'completed_years' => $completedYears,
            'working_days_served' => $workingDaysServed,
            'pro_rata_salary' => $proRataSalary,
            'leave_days' => $leaveDays,
            'leave_payout' => $leavePayout,
            'notice_days' => $noticeDays,
            'notice_pay' => $noticePay,
            'include_gratuity' => $includeGratuity,
            'gratuity_rate_pct' => round($gratuityRate * 100, 1),
            'gratuity' => $gratuity,
            'include_severance' => $includeSeverance,
            'severance' => $severance,
            'loan_balance' => $loanBalance,
            'total_earnings' => $totalEarnings,
            'net_settlement' => $netSettlement,
        ];
    }
}
