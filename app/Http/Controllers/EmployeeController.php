<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = Employee::with('activeContract')->orderBy('staff_no')->get();

        return view('admin.employees.index', compact('employees'));
    }

    public function create(): View
    {
        return view('admin.employees.form', [
            'employee' => new Employee(['status' => 'active', 'payment_method' => 'bank', 'job_category' => 'general']),
            'contract' => new EmployeeContract(['contract_type' => 'permanent', 'gratuity_rate' => 0]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEmployee($request);

        DB::transaction(function () use ($data, $request) {
            $userId = null;
            if ($request->boolean('create_portal_account') && ! empty($data['email'])) {
                $user = User::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'name' => "{$data['first_name']} {$data['last_name']}",
                        'password' => Hash::make('password'),
                        'role' => 'employee',
                    ]
                );
                $userId = $user->id;
            }

            $employee = Employee::create([
                'user_id' => $userId,
                'staff_no' => $data['staff_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'nrc_number' => $data['nrc_number'] ?? null,
                'tpin' => $data['tpin'] ?? null,
                'napsa_ssn' => $data['napsa_ssn'] ?? null,
                'nhima_number' => $data['nhima_number'] ?? null,
                'email' => $data['email'] ?? null,
                'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
                'job_title' => $data['job_title'],
                'department' => $data['department'] ?? null,
                'job_category' => $data['job_category'],
                'bank_name' => $data['bank_name'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_account_no' => $data['bank_account_no'] ?? null,
                'payment_method' => $data['payment_method'],
                'hire_date' => $data['hire_date'],
                'annual_leave_balance' => $data['annual_leave_balance'] ?? 0,
                'status' => $data['status'],
            ]);

            $this->saveContract($employee, $data);
        });

        return redirect()->route('employees.index')->with('success', 'Employee and contract saved successfully.');
    }

    public function edit(Employee $employee): View
    {
        $employee->load('activeContract');

        return view('admin.employees.form', [
            'employee' => $employee,
            'contract' => $employee->activeContract ?? new EmployeeContract(['contract_type' => 'permanent']),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validateEmployee($request, $employee->id);

        DB::transaction(function () use ($data, $employee, $request) {
            if ($request->boolean('create_portal_account') && ! $employee->user_id && ! empty($data['email'])) {
                $user = User::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'name' => "{$data['first_name']} {$data['last_name']}",
                        'password' => Hash::make('password'),
                        'role' => 'employee',
                    ]
                );
                $employee->user_id = $user->id;
            }

            $employee->fill([
                'staff_no' => $data['staff_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'nrc_number' => $data['nrc_number'] ?? null,
                'tpin' => $data['tpin'] ?? null,
                'napsa_ssn' => $data['napsa_ssn'] ?? null,
                'nhima_number' => $data['nhima_number'] ?? null,
                'email' => $data['email'] ?? null,
                'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
                'job_title' => $data['job_title'],
                'department' => $data['department'] ?? null,
                'job_category' => $data['job_category'],
                'bank_name' => $data['bank_name'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_account_no' => $data['bank_account_no'] ?? null,
                'payment_method' => $data['payment_method'],
                'hire_date' => $data['hire_date'],
                'annual_leave_balance' => $data['annual_leave_balance'] ?? $employee->annual_leave_balance,
                'status' => $data['status'],
            ])->save();

            $this->saveContract($employee, $data);
        });

        return redirect()->route('employees.index')->with('success', 'Employee updated successfully.');
    }

    private function saveContract(Employee $employee, array $data): void
    {
        $deductions = [];
        if (! empty($data['deduction_name']) && (float) ($data['deduction_amount'] ?? 0) > 0) {
            $deductions[] = [
                'name' => $data['deduction_name'],
                'amount' => (float) $data['deduction_amount'],
                'consent_signed' => (bool) ($data['deduction_consent'] ?? false),
            ];
        }

        EmployeeContract::updateOrCreate(
            ['employee_id' => $employee->id, 'is_active' => true],
            [
                'contract_type' => $data['contract_type'],
                'basic_salary' => $data['basic_salary'],
                'housing_allowance' => $data['housing_allowance'] ?? 0,
                'transport_allowance' => $data['transport_allowance'] ?? 0,
                'other_taxable_allowances' => $data['other_taxable_allowances'] ?? 0,
                'non_taxable_allowances' => $data['non_taxable_allowances'] ?? 0,
                'gratuity_rate' => $data['contract_type'] === 'fixed_term' ? ((float) ($data['gratuity_percent'] ?? 25) / 100) : 0,
                'recurring_deductions' => $deductions,
                'start_date' => $data['contract_start_date'] ?? $data['hire_date'],
                'end_date' => $data['contract_end_date'] ?: null,
                'is_active' => true,
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEmployee(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'staff_no' => ['required', 'string', 'max:32', 'unique:employees,staff_no,'.($ignoreId ?? 'NULL')],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'nrc_number' => ['nullable', 'string', 'max:50'],
            'tpin' => ['nullable', 'string', 'max:50'],
            'napsa_ssn' => ['nullable', 'string', 'max:50'],
            'nhima_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp_phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'job_category' => ['required', 'in:domestic,general,shop,skilled,management'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_branch' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['required', 'in:bank,mobile_money,cash'],
            'hire_date' => ['required', 'date'],
            'annual_leave_balance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive,terminated'],
            'contract_type' => ['required', 'in:permanent,fixed_term,casual'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_taxable_allowances' => ['nullable', 'numeric', 'min:0'],
            'non_taxable_allowances' => ['nullable', 'numeric', 'min:0'],
            'gratuity_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date'],
            'deduction_name' => ['nullable', 'string', 'max:100'],
            'deduction_amount' => ['nullable', 'numeric', 'min:0'],
            'deduction_consent' => ['nullable', 'boolean'],
        ]);
    }
}
