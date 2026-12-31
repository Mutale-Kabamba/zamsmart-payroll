<?php

namespace App\Http\Controllers;

use Illuminate\Validation\ValidationException;
use App\Services\BankDetailChangeService;
use App\Services\EmployerOnboardingService;
use App\Support\Tenant;
use Illuminate\Validation\Rule;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\PayComponent;
use App\Models\User;
use App\Services\EmployeeDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly EmployeeDocumentService $documentService,
    ) {}

    public function index(): View
    {
        $employees = Employee::with(['activeContract', 'documents'])->orderBy('staff_no')->get();

        return view('admin.employees.index', compact('employees'));
    }

    public function create(): View
    {
        PayComponent::ensureDefaultsSeeded();

        return view('admin.employees.form', [
            'employee' => new Employee(['status' => 'active', 'payment_method' => 'bank', 'job_category' => 'general', 'staff_no' => Employee::nextStaffNo()]),
            'contract' => new EmployeeContract(['contract_type' => 'permanent', 'gratuity_rate' => 0]),
            'payComponents' => PayComponent::active()->get(),
            'schedules' => \App\Models\WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'managers' => $this->managerOptions(isset($employee) && $employee->exists ? $employee : null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (blank($request->input('staff_no'))) {
            $request->merge(['staff_no' => Employee::nextStaffNo()]);
        }
        $data = $this->validateEmployee($request);

        if ($request->boolean('create_portal_account') && empty($data['email'])) {
            throw ValidationException::withMessages([
                'email' => 'An email address is required to create a Self-Service Portal login and send sign-in details.',
            ]);
        }

        $portalInviteSent = false;

        DB::transaction(function () use ($data, $request, &$portalInviteSent) {
            $userId = null;
            if ($request->boolean('create_portal_account') && ! empty($data['email'])) {
                $user = $this->portalUserFor($data);
                $userId = $user->id;
                $portalInviteSent = true;
            }

            $employee = Employee::create([
                'user_id' => $userId,
                'staff_no' => $data['staff_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'nrc_number' => $data['nrc_number'] ?? null,
                'tpin' => $data['tpin'] ?? null,
                'napsa_ssn' => $data['napsa_ssn'] ?? null,
                'napsa_exempt' => (bool) ($data['napsa_exempt'] ?? false),
                'napsa_exemption_category' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_category'] ?? null) : null,
                'napsa_exemption_ref' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_ref'] ?? null) : null,
                'napsa_exemption_scheme_joined_at' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_scheme_joined_at'] ?? null) : null,
                'napsa_exemption_document_id' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_document_id'] ?? null) : null,
                'napsa_exemption_verified_by' => ! empty($data['napsa_exempt']) ? $request->user()?->id : null,
                'napsa_exemption_verified_at' => ! empty($data['napsa_exempt']) ? now() : null,
                'nhima_number' => $data['nhima_number'] ?? null,
                'email' => $data['email'] ?? null,
                'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
                'job_title' => $data['job_title'],
                'department' => $data['department'] ?? null,
                'branch' => $data['branch'] ?? null,
                'cost_centre' => $data['cost_centre'] ?? null,
                'project' => $data['project'] ?? null,
                'probation_end_date' => $data['probation_end_date'] ?? null,
                'probation_extended' => (bool) ($data['probation_extended'] ?? false),
                'notice_period_days' => (int) ($data['notice_period_days'] ?? 30),
                'next_of_kin_name' => $data['next_of_kin_name'] ?? null,
                'next_of_kin_phone' => $data['next_of_kin_phone'] ?? null,
                'next_of_kin_relationship' => $data['next_of_kin_relationship'] ?? null,
                'job_category' => $data['job_category'],
                'wage_sector' => $data['wage_sector'] ?? null,
                'wage_grade' => $data['wage_grade'] ?? null,
                'is_wage_exempt' => (bool) ($data['is_wage_exempt'] ?? false),
                'pay_basis' => $data['pay_basis'] ?? 'monthly',
                'is_security_guard' => (bool) ($data['is_security_guard'] ?? false),
                'uses_own_tools' => (bool) ($data['uses_own_tools'] ?? false),
                'uses_own_machine' => (bool) ($data['uses_own_machine'] ?? false),
                ...$this->schedulePick($data),
                'reports_to_employee_id' => $data['reports_to_employee_id'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_code' => $data['bank_code'] ?? null,
                'bank_swift_code' => $data['bank_swift_code'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_sort_code' => $data['bank_sort_code'] ?? null,
                'bank_account_no' => $data['bank_account_no'] ?? null,
                'payment_method' => $data['payment_method'],
                'hire_date' => $data['hire_date'],
                'annual_leave_balance' => $data['annual_leave_balance'] ?? 0,
                'status' => $data['status'],
                'custom_fields' => $this->customFieldsInput($data),
            ]);

            $this->saveContract($employee, $data);

            if ((float) $employee->annual_leave_balance != 0.0) {
                \App\Models\LeaveLedgerEntry::create([
                    'company_profile_id' => $employee->company_profile_id, 'employee_id' => $employee->id, 'leave_type' => 'annual',
                    'entry_type' => 'opening', 'days' => $employee->annual_leave_balance, 'balance_after' => $employee->annual_leave_balance,
                    'note' => 'Balance brought forward', 'recorded_by' => Auth::id(),
                ]);
            }

            // Auto-assign all active required onboarding document prompts as in-app notifications (no separate email on create).
            $this->documentService->assignRequiredDocuments($employee, Auth::user(), sendEmail: false);
        });

        $message = $portalInviteSent
            ? 'Employee saved. Portal login details have been sent by email, and required document prompts will show as an in-app notification upon login.'
            : 'Employee, contract, and required document prompts saved successfully.';

        return redirect()->route('employees.index')->with('success', $message);
    }

    public function edit(Employee $employee): View
    {
        PayComponent::ensureDefaultsSeeded();
        $employee->load('activeContract');

        return view('admin.employees.form', [
            'employee' => $employee,
            'contract' => $employee->activeContract ?? new EmployeeContract(['contract_type' => 'permanent']),
            'payComponents' => PayComponent::active()->get(),
            'schedules' => \App\Models\WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'managers' => $this->managerOptions(isset($employee) && $employee->exists ? $employee : null),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validateEmployee($request, $employee->id);
        $bankChange = null;

        DB::transaction(function () use ($data, $employee, $request, &$bankChange) {
            if ($request->boolean('create_portal_account') && ! $employee->user_id && empty($data['email'])) {
                throw ValidationException::withMessages([
                    'email' => 'An email address is required to create a Self-Service Portal login and send sign-in details.',
                ]);
            }

            if ($request->boolean('create_portal_account') && ! $employee->user_id && ! empty($data['email'])) {
                $user = $this->portalUserFor($data);
                $employee->user_id = $user->id;
            }

            $employee->fill([
                'staff_no' => $data['staff_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'nrc_number' => $data['nrc_number'] ?? null,
                'tpin' => $data['tpin'] ?? null,
                'napsa_ssn' => $data['napsa_ssn'] ?? null,
                'napsa_exempt' => (bool) ($data['napsa_exempt'] ?? false),
                'napsa_exemption_category' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_category'] ?? null) : null,
                'napsa_exemption_ref' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_ref'] ?? null) : null,
                'napsa_exemption_scheme_joined_at' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_scheme_joined_at'] ?? null) : null,
                'napsa_exemption_document_id' => ! empty($data['napsa_exempt']) ? ($data['napsa_exemption_document_id'] ?? null) : null,
                'napsa_exemption_verified_by' => ! empty($data['napsa_exempt']) ? $request->user()?->id : null,
                'napsa_exemption_verified_at' => ! empty($data['napsa_exempt']) ? now() : null,
                'nhima_number' => $data['nhima_number'] ?? null,
                'email' => $data['email'] ?? null,
                'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
                'job_title' => $data['job_title'],
                'department' => $data['department'] ?? null,
                'branch' => $data['branch'] ?? null,
                'cost_centre' => $data['cost_centre'] ?? null,
                'project' => $data['project'] ?? null,
                'probation_end_date' => $data['probation_end_date'] ?? null,
                'probation_extended' => (bool) ($data['probation_extended'] ?? false),
                'notice_period_days' => (int) ($data['notice_period_days'] ?? 30),
                'next_of_kin_name' => $data['next_of_kin_name'] ?? null,
                'next_of_kin_phone' => $data['next_of_kin_phone'] ?? null,
                'next_of_kin_relationship' => $data['next_of_kin_relationship'] ?? null,
                'job_category' => $data['job_category'],
                'wage_sector' => $data['wage_sector'] ?? null,
                'wage_grade' => $data['wage_grade'] ?? null,
                'is_wage_exempt' => (bool) ($data['is_wage_exempt'] ?? false),
                'pay_basis' => $data['pay_basis'] ?? 'monthly',
                'is_security_guard' => (bool) ($data['is_security_guard'] ?? false),
                'uses_own_tools' => (bool) ($data['uses_own_tools'] ?? false),
                'uses_own_machine' => (bool) ($data['uses_own_machine'] ?? false),
                ...$this->schedulePick($data),
                'reports_to_employee_id' => $this->managerPick($data, $employee),
                'hire_date' => $data['hire_date'],
                'status' => $data['status'],
                'custom_fields' => $this->customFieldsInput($data),
            ])->save();

            if (isset($data['annual_leave_balance'])) {
                app(\App\Services\LeaveService::class)->adjustAnnual($employee, (float) $data['annual_leave_balance'], $request->user());
            }

            $this->saveContract($employee, $data);

            // Where pay goes is changed only through the approval gate.
            $bankChange = app(BankDetailChangeService::class)->propose($employee, [
                'payment_method' => $data['payment_method'],
                'bank_name' => $data['bank_name'] ?? null,
                'bank_code' => $data['bank_code'] ?? null,
                'bank_swift_code' => $data['bank_swift_code'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_sort_code' => $data['bank_sort_code'] ?? null,
                'bank_account_no' => $data['bank_account_no'] ?? null,
            ], $request->user(), 'staff');
        });

        $message = 'Employee updated successfully.';
        if ($bankChange?->status === 'pending') {
            $message .= ' The new payment details are waiting for another admin to approve them; payroll uses the current details until then.';
        }

        return redirect()->route('employees.index')->with('success', $message);
    }

    /** Archive (inactive) or restore (active) an employee while preserving all history. */
    public function archive(Employee $employee): RedirectResponse
    {
        $archiving = $employee->status === 'active';
        $employee->update([
            'status' => $archiving ? 'inactive' : 'active',
        ]);

        \App\Models\ActivityLog::record(
            'people',
            ($archiving ? 'Archived' : 'Restored')." employee {$employee->full_name} ({$employee->staff_no})",
            route('employees.index'),
        );

        return back()->with('success', $archiving
            ? "{$employee->full_name} archived. They won't appear in new payroll runs, and their history is kept."
            : "{$employee->full_name} restored to Active.");
    }

    /** Permanently delete an employee (blocked if they appear in an approved/paid payroll run). */
    public function destroy(Employee $employee): RedirectResponse
    {
        $hasLockedPayroll = $employee->payrollItems()
            ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
            ->exists();

        if ($hasLockedPayroll) {
            return back()->withErrors([
                'employees' => "{$employee->full_name} appears in an approved/paid payroll run and cannot be deleted. Archive them instead to preserve statutory records.",
            ]);
        }

        $name = $employee->full_name;
        DB::transaction(function () use ($employee) {
            $employee->payrollItems()->delete();
            $employee->documents()->delete();
            $employee->contracts()->delete();
            $employee->delete();
        });

        \App\Models\ActivityLog::record('people', "Deleted employee {$name}", route('employees.index'));

        return back()->with('success', "{$name} deleted permanently.");
    }

    /** Admin-only bulk clear: deletes all employees with no approved/paid payroll history (requires typing CLEAR). */
    public function clearAll(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_clear' => ['required', 'in:CLEAR'],
        ], [
            'confirm_clear.in' => 'Type CLEAR in capital letters to confirm.',
        ]);

        $deleted = 0;
        $kept = 0;

        DB::transaction(function () use (&$deleted, &$kept) {
            foreach (Employee::query()->get() as $employee) {
                $hasLocked = $employee->payrollItems()
                    ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
                    ->exists();

                if ($hasLocked) {
                    $employee->update(['status' => 'inactive']);
                    $kept++;

                    continue;
                }

                $employee->payrollItems()->delete();
                $employee->documents()->delete();
                $employee->contracts()->delete();
                $employee->delete();
                $deleted++;
            }
        });

        \App\Models\ActivityLog::record('people', "Cleared {$deleted} employees ({$kept} archived because they had approved payroll history)", route('employees.index'));

        $msg = "Cleared {$deleted} ".($deleted === 1 ? 'employee' : 'employees').'.';
        if ($kept > 0) {
            $msg .= " {$kept} ".($kept === 1 ? 'employee was' : 'employees were').' archived instead of deleted because they appear in approved/paid payroll runs.';
        }

        return redirect()->route('employees.index')->with('success', $msg);
    }

    private function saveContract(Employee $employee, array $data): void
    {
        $basicSalary = (float) $data['basic_salary'];

        $recurringEarnings = [];
        if (array_key_exists('recurring_earnings', $data) && is_array($data['recurring_earnings'])) {
            foreach ($data['recurring_earnings'] as $e) {
                $name = trim((string) ($e['name'] ?? ''));
                $rate = (float) ($e['rate'] ?? 0);
                if ($name === '' || $rate <= 0) {
                    continue;
                }
                $calcType = $e['calculation_type'] ?? 'fixed';
                $qty = max(0.0, (float) ($e['quantity'] ?? 1));
                $amount = match ($calcType) {
                    'percentage_basic', 'percentage_gross' => round($basicSalary * ($rate / 100), 2),
                    'rate_x_qty' => round($rate * $qty, 2),
                    default => round($rate, 2),
                };
                $recurringEarnings[] = [
                    'pay_component_id' => ! empty($e['pay_component_id']) ? (int) $e['pay_component_id'] : null,
                    'code' => ! empty($e['code']) ? strtoupper(trim((string) $e['code'])) : null,
                    'name' => $name,
                    'calculation_type' => $calcType,
                    'rate' => $rate,
                    'quantity' => $qty,
                    'amount' => $amount,
                    'is_taxable' => (bool) ($e['is_taxable'] ?? true),
                    'is_pro_rata' => (bool) ($e['is_pro_rata'] ?? false),
                ];
            }
        }

        $deductions = [];
        if (array_key_exists('recurring_deductions', $data) && is_array($data['recurring_deductions'])) {
            foreach ($data['recurring_deductions'] as $d) {
                $name = trim((string) ($d['name'] ?? ''));
                $rate = (float) ($d['rate'] ?? $d['amount'] ?? 0);
                if ($name === '' || $rate <= 0) {
                    continue;
                }
                $calcType = $d['calculation_type'] ?? 'fixed';
                $qty = max(0.0, (float) ($d['quantity'] ?? 1));
                $amount = match ($calcType) {
                    'percentage_basic', 'percentage_gross' => round($basicSalary * ($rate / 100), 2),
                    'rate_x_qty' => round($rate * $qty, 2),
                    default => round($rate, 2),
                };
                $deductions[] = [
                    'pay_component_id' => ! empty($d['pay_component_id']) ? (int) $d['pay_component_id'] : null,
                    'code' => ! empty($d['code']) ? strtoupper(trim((string) $d['code'])) : null,
                    'name' => $name,
                    'calculation_type' => $calcType,
                    'rate' => $rate,
                    'quantity' => $qty,
                    'amount' => $amount,
                    'consent_signed' => (bool) ($d['consent_signed'] ?? false),
                ];
            }
        } elseif (! empty($data['deduction_name']) && (float) ($data['deduction_amount'] ?? 0) > 0) {
            $deductions[] = [
                'name' => $data['deduction_name'],
                'calculation_type' => 'fixed',
                'rate' => (float) $data['deduction_amount'],
                'quantity' => 1,
                'amount' => (float) $data['deduction_amount'],
                'consent_signed' => (bool) ($data['deduction_consent'] ?? false),
            ];
        }

        $otherTaxable = ! empty($recurringEarnings)
            ? round(collect($recurringEarnings)->where('is_taxable', true)->sum('amount'), 2)
            : (float) ($data['other_taxable_allowances'] ?? 0);
        $nonTaxable = ! empty($recurringEarnings)
            ? round(collect($recurringEarnings)->where('is_taxable', false)->sum('amount'), 2)
            : (float) ($data['non_taxable_allowances'] ?? 0);

        $isGraduateIntern = $data['contract_type'] === 'internship' && ($data['internship_subtype'] ?? null) === 'graduate_intern';
        $isAcademicAttachment = $data['contract_type'] === 'internship' && ($data['internship_subtype'] ?? null) === 'academic_attachment';
        $gratuityRate = in_array($data['contract_type'], ['fixed_term'], true) || $isGraduateIntern
            ? ((float) ($data['gratuity_percent'] ?? ($isGraduateIntern ? 0 : 25)) / 100)
            : 0;

        EmployeeContract::updateOrCreate(
            ['employee_id' => $employee->id, 'is_active' => true],
            [
                'contract_type' => $data['contract_type'],
                'internship_subtype' => $data['contract_type'] === 'internship' ? ($data['internship_subtype'] ?? 'academic_attachment') : null,
                'institution_name' => $data['contract_type'] === 'internship' ? ($data['institution_name'] ?? null) : null,
                'attachment_letter_document_id' => $data['contract_type'] === 'internship' ? ($data['attachment_letter_document_id'] ?? null) : null,
                'stipend_mode' => $data['contract_type'] === 'internship' ? (bool) ($data['stipend_mode'] ?? $isAcademicAttachment) : false,
                'pay_basis' => $data['pay_basis'] ?? $employee->pay_basis ?? 'monthly',
                'piece_unit_label' => ($data['pay_basis'] ?? 'monthly') === 'piece_rate' ? ($data['piece_unit_label'] ?? 'unit') : null,
                'piece_default_rate' => ($data['pay_basis'] ?? 'monthly') === 'piece_rate' ? ($data['piece_default_rate'] ?? null) : null,
                'currency' => $data['currency'] ?? 'ZMW',
                'basic_salary' => $basicSalary,
                'housing_allowance' => $data['housing_allowance'] ?? 0,
                'transport_allowance' => $data['transport_allowance'] ?? 0,
                'other_taxable_allowances' => $otherTaxable,
                'non_taxable_allowances' => $nonTaxable,
                'recurring_earnings' => $recurringEarnings,
                'gratuity_rate' => $gratuityRate,
                'leave_accrual_rate' => isset($data['leave_accrual_rate']) && $data['leave_accrual_rate'] !== '' ? (float) $data['leave_accrual_rate'] : null,
                'leave_daily_divisor' => isset($data['leave_daily_divisor']) && $data['leave_daily_divisor'] !== '' ? (int) $data['leave_daily_divisor'] : null,
                'recurring_deductions' => $deductions,
                'start_date' => $data['contract_start_date'] ?? $data['hire_date'],
                'end_date' => ! empty($data['contract_end_date']) ? $data['contract_end_date'] : null,
                'is_active' => true,
            ]
        );
    }

    /** HR sends the employee a new temporary password (and confirm link, if still unconfirmed). */
    public function resendLogin(Employee $employee, EmployerOnboardingService $onboarding): RedirectResponse
    {
        $user = $employee->user;

        if (! $user || $user->role !== User::ROLE_EMPLOYEE || $user->company_profile_id !== Tenant::id()) {
            return back()->withErrors(['portal' => 'This employee has no portal login yet. Tick "Create Employee Self-Service portal login" and save first.']);
        }

        if ($error = $onboarding->resendEmployeePortalLogin($user)) {
            return back()->withErrors(['portal' => $error]);
        }

        return back()->with('success', "New login details sent to {$user->email}. Their previous password no longer works.");
    }

    /**
     * Finds or creates the employee's portal login. An existing account is only
     * reused if it is an employee login of this same employer, so one employer
     * can never attach another employer's (or ZamSmart's) account.
     */
    private function portalUserFor(array $data): User
    {
        $existing = User::where('email', $data['email'])->first();

        if ($existing) {
            if ($existing->company_profile_id !== Tenant::id() || ! in_array($existing->role, [User::ROLE_EMPLOYEE], true)) {
                throw ValidationException::withMessages([
                    'email' => 'This email is already used by another account. Use a different email for the portal login.',
                ]);
            }

            return $existing;
        }

        // Generated temporary password: emailed to the employee, who must replace it at first sign-in.
        $temporaryPassword = Str::password(12, symbols: false);

        $user = User::create([
            'name' => "{$data['first_name']} {$data['last_name']}",
            'email' => $data['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => Tenant::id(),
        ]);
        $user->forceFill(['must_change_password' => true])->save();

        // Sign-in details (and the confirm-email link, when verification is on) go out once the save commits.
        DB::afterCommit(fn () => app(EmployerOnboardingService::class)->sendEmployeePortalInvite($user, $temporaryPassword));

        return $user;
    }

    /** @return array<string, string>|null */
    private function customFieldsInput(array $data): ?array
    {
        $allowed = collect(\App\Support\EmployeeFieldSetup::customFields())->pluck('key')->all();
        if (empty($allowed)) {
            return null;
        }

        $out = [];
        foreach ($allowed as $key) {
            $val = trim((string) ($data['custom_fields'][$key] ?? ''));
            if ($val !== '') {
                $out[$key] = $val;
            }
        }

        return $out ?: null;
    }

    /** Active employees who can be picked as a line manager (not the employee themselves). */
    private function managerOptions(?Employee $employee)
    {
        return Employee::query()->where('status', 'active')->when($employee, fn ($q) => $q->whereKeyNot($employee->id))
            ->orderBy('first_name')->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'job_title', 'user_id']);
    }

    /** The chosen line manager, refusing a reporting loop (A → B → A). */
    private function managerPick(array $data, Employee $employee): ?int
    {
        $manager = ($data['reports_to_employee_id'] ?? null) ? Employee::find($data['reports_to_employee_id']) : null;
        if ($manager && $employee->wouldLoopWith($manager)) {
            throw ValidationException::withMessages(['reports_to_employee_id' => "{$employee->first_name} can't report to {$manager->full_name}: that would make a loop."]);
        }

        return $manager?->id;
    }

    /** @return array{work_schedule_id: ?int, schedule_offset: int} */
    private function schedulePick(array $data): array
    {
        $schedule = ($data['work_schedule_id'] ?? null) ? \App\Models\WorkSchedule::find($data['work_schedule_id']) : null;
        $offset = $schedule?->isRotating() ? max(0, min($schedule->length(), (int) ($data['schedule_start_day'] ?? 1)) - 1) : 0;

        return ['work_schedule_id' => $schedule?->id, 'schedule_offset' => $offset];
    }

    private function validateEmployee(Request $request, ?int $ignoreId = null): array
    {
        // Auto-normalize Zambian IDs & phone numbers before validating so messy spaces/dashes/097... work seamlessly.
        $request->merge([
            'nrc_number' => \App\Support\ZambiaInput::normalizeNrc($request->input('nrc_number')),
            'tpin' => \App\Support\ZambiaInput::normalizeDigits($request->input('tpin')),
            'napsa_ssn' => \App\Support\ZambiaInput::normalizeDigits($request->input('napsa_ssn')),
            'nhima_number' => \App\Support\ZambiaInput::normalizeNhima($request->input('nhima_number')),
            'whatsapp_phone' => \App\Support\ZambiaInput::normalizePhone($request->input('whatsapp_phone')),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $companyId = Tenant::id();
        $isActive = $request->input('status', 'active') === 'active';

        $data = $request->validate([
            'staff_no' => ['required', 'string', 'max:32', Rule::unique('employees', 'staff_no')->where('company_profile_id', $companyId)->ignore($ignoreId)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'branch' => ['nullable', 'string', 'max:100'],
            'cost_centre' => ['nullable', 'string', 'max:100'],
            'project' => ['nullable', 'string', 'max:100'],
            'probation_end_date' => ['nullable', 'date'],
            'probation_extended' => ['nullable', 'boolean'],
            'notice_period_days' => ['nullable', 'integer', 'min:0', 'max:180'],
            'next_of_kin_name' => ['nullable', 'string', 'max:150'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:40'],
            'next_of_kin_relationship' => ['nullable', 'string', 'max:60'],
            'nrc_number' => array_filter([
                'nullable', 'string', 'max:50',
                \App\Support\ZambiaInput::nrcRule(),
                $isActive ? \App\Support\ZambiaInput::uniqueActiveEmployeeRule('nrc_number', $companyId, $ignoreId) : null,
            ]),
            'tpin' => array_filter([
                'nullable', 'string', 'max:50',
                \App\Support\ZambiaInput::tpinRule(),
                $isActive ? \App\Support\ZambiaInput::uniqueActiveEmployeeRule('tpin', $companyId, $ignoreId) : null,
            ]),
            'napsa_ssn' => array_filter([
                'nullable', 'string', 'max:50',
                \App\Support\ZambiaInput::ssnRule(),
                $isActive ? \App\Support\ZambiaInput::uniqueActiveEmployeeRule('napsa_ssn', $companyId, $ignoreId) : null,
            ]),
            'napsa_exempt' => ['nullable', 'boolean'],
            'napsa_exemption_category' => ['nullable', Rule::in(array_keys(Employee::NAPSA_EXEMPTION_CATEGORIES))],
            'napsa_exemption_ref' => ['nullable', 'string', 'max:100'],
            'napsa_exemption_scheme_joined_at' => ['nullable', 'date'],
            'napsa_exemption_document_id' => ['nullable', 'integer', Rule::exists('employee_documents', 'id')],
            'nhima_number' => ['nullable', 'string', 'max:50', \App\Support\ZambiaInput::nhimaRule()],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp_phone' => ['nullable', 'string', 'max:30', \App\Support\ZambiaInput::phoneRule()],
            'job_title' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'job_category' => ['required', 'in:domestic,general,shop,skilled,management'],
            'wage_sector' => ['nullable', 'in:general,shop,domestic,transport,exempt'],
            'wage_grade' => ['nullable', 'string', 'max:40'],
            'is_wage_exempt' => ['nullable', 'boolean'],
            'pay_basis' => ['nullable', 'in:monthly,hourly,piece_rate'],
            'is_security_guard' => ['nullable', 'boolean'],
            'uses_own_tools' => ['nullable', 'boolean'],
            'uses_own_machine' => ['nullable', 'boolean'],
            'work_schedule_id' => ['nullable', 'integer', Rule::exists('work_schedules', 'id')->where('company_profile_id', Tenant::id())],
            'schedule_start_day' => ['nullable', 'integer', 'min:1', 'max:'.\App\Models\WorkSchedule::MAX_CYCLE],
            'reports_to_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'bank_swift_code' => ['nullable', 'string', 'max:20'],
            'bank_branch' => ['nullable', 'string', 'max:100'],
            'bank_sort_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 \-]*$/'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['required', 'in:bank,mobile_money,cash'],
            'hire_date' => ['required', 'date'],
            'annual_leave_balance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive,terminated'],
            'contract_type' => ['required', 'in:permanent,fixed_term,casual,internship'],
            'internship_subtype' => ['nullable', 'in:academic_attachment,graduate_intern'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'attachment_letter_document_id' => ['nullable', 'integer', Rule::exists('employee_documents', 'id')],
            'stipend_mode' => ['nullable', 'boolean'],
            'piece_unit_label' => ['nullable', 'string', 'max:40'],
            'piece_default_rate' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::in(array_keys(\App\Models\EmployeeContract::CURRENCIES))],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_taxable_allowances' => ['nullable', 'numeric', 'min:0'],
            'non_taxable_allowances' => ['nullable', 'numeric', 'min:0'],
            'gratuity_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'leave_accrual_rate' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'leave_daily_divisor' => ['nullable', 'integer', 'min:1', 'max:31'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date'],
            'deduction_name' => ['nullable', 'string', 'max:100'],
            'deduction_amount' => ['nullable', 'numeric', 'min:0'],
            'deduction_consent' => ['nullable', 'boolean'],
            'recurring_earnings' => ['nullable', 'array'],
            'recurring_earnings.*.pay_component_id' => ['nullable', 'integer'],
            'recurring_earnings.*.code' => ['nullable', 'string', 'max:50'],
            'recurring_earnings.*.name' => ['nullable', 'string', 'max:120'],
            'recurring_earnings.*.calculation_type' => ['nullable', 'in:fixed,percentage_basic,percentage_gross,rate_x_qty'],
            'recurring_earnings.*.rate' => ['nullable', 'numeric', 'min:0'],
            'recurring_earnings.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'recurring_earnings.*.is_taxable' => ['nullable', 'boolean'],
            'recurring_earnings.*.is_pro_rata' => ['nullable', 'boolean'],
            'recurring_deductions' => ['nullable', 'array'],
            'recurring_deductions.*.pay_component_id' => ['nullable', 'integer'],
            'recurring_deductions.*.code' => ['nullable', 'string', 'max:50'],
            'recurring_deductions.*.name' => ['nullable', 'string', 'max:120'],
            'recurring_deductions.*.calculation_type' => ['nullable', 'in:fixed,percentage_basic,percentage_gross,rate_x_qty'],
            'recurring_deductions.*.rate' => ['nullable', 'numeric', 'min:0'],
            'recurring_deductions.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'recurring_deductions.*.consent_signed' => ['nullable', 'boolean'],
            'custom_fields' => ['nullable', 'array'],
            'custom_fields.*' => ['nullable', 'string', 'max:255'],
        ]);

        // Payment details must be usable for a payout file: Zambian mobile numbers that match the provider, sane bank accounts.
        $data = \App\Support\PaymentDetails::normalize($data);
        // Details can be added later (the payout panel flags anyone still missing them); what is entered must be usable.
        if (filled($data['bank_account_no'] ?? null)
            && $problems = \App\Support\PaymentDetails::problems($data['payment_method'], $data['bank_name'] ?? null, $data['bank_account_no'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bank_account_no' => $problems]);
        }

        // Require an attachment letter on academic internships before exempting NAPSA or minimum wage.
        if (($data['contract_type'] ?? null) === 'internship'
            && ($data['internship_subtype'] ?? null) === 'academic_attachment'
            && (! empty($data['napsa_exempt']) || ! empty($data['is_wage_exempt']))
            && empty($data['attachment_letter_document_id'])
            && empty($data['napsa_exemption_document_id'])) {
            throw ValidationException::withMessages([
                'attachment_letter_document_id' => 'Upload and link the University / College attachment letter before exempting an Academic Attachment intern from NAPSA or minimum wage.',
            ]);
        }

        return $data;
    }
}
