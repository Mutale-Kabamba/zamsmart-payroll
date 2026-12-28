<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Bank;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeOnboardingInvite;
use App\Support\Tenant;
use App\Support\ZambiaInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * One-click Employee Self-Onboarding Link:
 * HR generates a private link -> new hire fills their own NRC, TPIN, SSN, NHIMA, Phone,
 * and Bank/MoMo details -> HR reviews and clicks Verify & Activate.
 */
class EmployeeOnboardingController extends Controller
{
    public function index(): View
    {
        $invites = EmployeeOnboardingInvite::query()
            ->with('employee')
            ->latest()
            ->get();

        return view('admin.employees.self-onboarding', compact('invites'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $invite = EmployeeOnboardingInvite::create([
            'company_profile_id' => Tenant::id(),
            'created_by' => $request->user()?->id,
            'token' => Str::random(40),
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
            'job_title' => $data['job_title'] ?? null,
            'department' => $data['department'] ?? null,
            'basic_salary' => $data['basic_salary'] ?? null,
            'status' => 'pending',
            'expires_at' => now()->addDays(14),
        ]);

        ActivityLog::record('employees', 'Created employee self-onboarding invite link', route('employees.self-onboarding.index'));

        return back()->with('success', 'Onboarding link created! Share it with the new hire: '.$invite->url());
    }

    public function showPublic(string $token): View
    {
        $invite = EmployeeOnboardingInvite::withoutGlobalScopes()
            ->with('company')
            ->where('token', $token)
            ->firstOrFail();

        $banks = Bank::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
            ->orderBy('short_name')
            ->get(['short_name', 'category']);

        return view('onboarding.employee-form', [
            'invite' => $invite,
            'company' => $invite->company,
            'commercialBanks' => $banks->where('category', 'commercial_bank')->pluck('short_name')->values(),
            'otherBanks' => $banks->where('category', '!=', 'commercial_bank')->pluck('short_name')->values(),
        ]);
    }

    public function submitPublic(Request $request, string $token): RedirectResponse
    {
        $invite = EmployeeOnboardingInvite::withoutGlobalScopes()
            ->where('token', $token)
            ->firstOrFail();

        abort_if($invite->status === 'activated', 410, 'This onboarding link has already been completed.');
        abort_if($invite->isExpired(), 410, 'This onboarding link has expired. Ask HR for a new link.');

        $request->merge([
            'nrc_number' => ZambiaInput::normalizeNrc($request->input('nrc_number')),
            'tpin' => ZambiaInput::normalizeDigits($request->input('tpin')),
            'napsa_ssn' => ZambiaInput::normalizeDigits($request->input('napsa_ssn')),
            'nhima_number' => ZambiaInput::normalizeNhima($request->input('nhima_number')),
            'whatsapp_phone' => ZambiaInput::normalizePhone($request->input('whatsapp_phone')),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'nrc_number' => ['required', 'string', 'max:50', ZambiaInput::nrcRule()],
            'tpin' => ['nullable', 'string', 'max:50', ZambiaInput::tpinRule()],
            'napsa_ssn' => ['nullable', 'string', 'max:50', ZambiaInput::ssnRule()],
            'nhima_number' => ['nullable', 'string', 'max:50', ZambiaInput::nhimaRule()],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp_phone' => ['required', 'string', 'max:30', ZambiaInput::phoneRule()],
            'payment_method' => ['required', 'in:bank,mobile_money,cash'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_branch' => ['nullable', 'string', 'max:120'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'bank_swift_code' => ['nullable', 'string', 'max:20'],
            'bank_sort_code' => ['nullable', 'string', 'max:20'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
        ]);

        $invite->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] ?? $invite->email,
            'payload' => $data,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        return back()->with('submitted', true);
    }

    public function activate(Request $request, EmployeeOnboardingInvite $invite): RedirectResponse
    {
        abort_unless((int) $invite->company_profile_id === (int) Tenant::id(), 404);
        abort_unless($invite->status === 'submitted' && is_array($invite->payload), 422, 'Invite has not been submitted yet.');

        $p = $invite->payload;
        $companyId = Tenant::id();

        $employee = DB::transaction(function () use ($invite, $p, $companyId) {
            $nextNum = Employee::where('company_profile_id', $companyId)->count() + 1;
            $staffNo = 'EMP-'.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            while (Employee::where('company_profile_id', $companyId)->where('staff_no', $staffNo)->exists()) {
                $nextNum++;
                $staffNo = 'EMP-'.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }

            $employee = Employee::create([
                'company_profile_id' => $companyId,
                'staff_no' => $staffNo,
                'first_name' => $p['first_name'],
                'last_name' => $p['last_name'],
                'nrc_number' => $p['nrc_number'] ?? null,
                'tpin' => $p['tpin'] ?? null,
                'napsa_ssn' => $p['napsa_ssn'] ?? null,
                'nhima_number' => $p['nhima_number'] ?? null,
                'email' => $p['email'] ?? $invite->email,
                'whatsapp_phone' => $p['whatsapp_phone'] ?? null,
                'job_title' => $invite->job_title ?: 'Staff Member',
                'department' => $invite->department,
                'job_category' => 'general',
                'payment_method' => $p['payment_method'] ?? 'cash',
                'bank_name' => ($p['payment_method'] ?? 'cash') === 'cash' ? null : ($p['bank_name'] ?? null),
                'bank_branch' => ($p['payment_method'] ?? 'cash') === 'bank' ? ($p['bank_branch'] ?? null) : null,
                'bank_code' => ($p['payment_method'] ?? 'cash') === 'bank' ? ($p['bank_code'] ?? null) : null,
                'bank_swift_code' => ($p['payment_method'] ?? 'cash') === 'bank' ? ($p['bank_swift_code'] ?? null) : null,
                'bank_sort_code' => ($p['payment_method'] ?? 'cash') === 'bank' ? ($p['bank_sort_code'] ?? null) : null,
                'bank_account_no' => ($p['payment_method'] ?? 'cash') === 'cash' ? null : ($p['bank_account_no'] ?? null),
                'hire_date' => now()->toDateString(),
                'status' => 'active',
            ]);

            if ($invite->basic_salary !== null && $invite->basic_salary > 0) {
                EmployeeContract::create([
                    'employee_id' => $employee->id,
                    'contract_type' => 'permanent',
                    'basic_salary' => $invite->basic_salary,
                    'start_date' => now()->toDateString(),
                    'is_active' => true,
                ]);
            }

            $invite->update([
                'status' => 'activated',
                'employee_id' => $employee->id,
                'activated_at' => now(),
            ]);

            return $employee;
        });

        ActivityLog::record('employees', "Activated self-onboarded employee {$employee->full_name}", route('employees.edit', $employee));

        return redirect()->route('employees.edit', $employee)
            ->with('success', "{$employee->full_name} ({$employee->staff_no}) has been activated! Review their contract and save.");
    }

    public function destroy(EmployeeOnboardingInvite $invite): RedirectResponse
    {
        abort_unless((int) $invite->company_profile_id === (int) Tenant::id(), 404);
        $invite->delete();

        return back()->with('success', 'Onboarding invite removed.');
    }
}
