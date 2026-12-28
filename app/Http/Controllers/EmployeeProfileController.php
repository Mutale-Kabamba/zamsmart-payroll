<?php

namespace App\Http\Controllers;

use App\Models\ContractDocument;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\WorkSchedule;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unified Full Employee Profile controller for both Admin and Employee self-service.
 * Enforces strict tenant isolation, own-profile scoping for employees, and
 * restricts compensation visibility to payroll-permitted staff + the employee.
 */
class EmployeeProfileController extends Controller
{
    public function showAdmin(Employee $employee): View
    {
        $user = Auth::user();
        $canViewPay = $user->can('prepare-payroll') || $user->can('approve-payroll');

        return $this->renderProfile($employee, 'admin', $canViewPay);
    }

    public function showPortal(): View
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return view('portal.unlinked');
        }

        return $this->renderProfile($employee, 'employee', true);
    }

    public function quickUpdateAdmin(Request $request, Employee $employee): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'job_title' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:100'],
            'job_category' => ['nullable', 'in:domestic,general,shop,skilled,management'],
            'reports_to_employee_id' => ['nullable', 'integer'],
            'work_schedule_id' => ['nullable', 'integer'],
            'email' => ['nullable', 'email', 'max:160'],
            'whatsapp_phone' => ['nullable', 'string', 'max:40'],
            'nrc_number' => ['nullable', 'string', 'max:40'],
            'tpin' => ['nullable', 'string', 'max:40'],
            'napsa_ssn' => ['nullable', 'string', 'max:40'],
            'nhima_number' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['nullable', 'in:bank,mobile_money,cash'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_branch' => ['nullable', 'string', 'max:120'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
        ]);

        if (array_key_exists('reports_to_employee_id', $data) && $data['reports_to_employee_id']) {
            $manager = Employee::query()->find($data['reports_to_employee_id']);
            if (! $manager || $employee->wouldLoopWith($manager)) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Invalid line manager selection.'], 422)
                    : back()->withErrors(['reports_to_employee_id' => 'Invalid line manager selection.']);
            }
        }

        if (filled($data['department'] ?? null)) {
            Department::ensureExists($data['department']);
        }

        $employee->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Profile updated.',
                'employee' => $employee->fresh()->only(array_keys($data)),
            ]);
        }

        return back()->with('success', 'Employee profile updated.');
    }

    public function updatePortalContact(Request $request): JsonResponse|RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'whatsapp_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $employee->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Phone number updated.',
                'whatsapp_phone' => $employee->whatsapp_phone,
            ]);
        }

        return back()->with('success', 'Phone number updated.');
    }

    /** Employee sets, updates, or clears their personal PDF unlock code (encrypts all PDFs). */
    public function updateDocumentLock(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 403);

        if ($request->boolean('remove_lock')) {
            $employee->update(['document_unlock_code' => null]);

            return back()->with('success', 'Document unlock code removed. Your PDFs are now unlocked.');
        }

        $data = $request->validate([
            'unlock_code' => ['required', 'string', 'min:4', 'max:32', 'confirmed'],
        ], [
            'unlock_code.min' => 'Use at least 4 characters or digits for your document unlock code.',
            'unlock_code.confirmed' => 'The two unlock codes do not match.',
        ]);

        $employee->update(['document_unlock_code' => $data['unlock_code']]);

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifySecurityEvent(
            Auth::user(),
            Tenant::company(),
            'Your ZamSmart document unlock code (PDF password) was updated. If this was not you, contact HR immediately.'
        );

        return back()->with('success', 'Document unlock code saved. All your PDF documents are now password-protected.');
    }

    public function uploadAdminAvatar(Request $request, Employee $employee): RedirectResponse
    {
        $this->storeAvatar($request, $employee);

        return back()->with('success', 'Profile photo updated.');
    }

    public function uploadPortalAvatar(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 403);

        $this->storeAvatar($request, $employee);

        return back()->with('success', 'Profile photo updated.');
    }

    public function showAdminAvatar(Employee $employee): StreamedResponse
    {
        return $this->streamAvatar($employee);
    }

    public function showPortalAvatar(): StreamedResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 404);

        return $this->streamAvatar($employee);
    }

    private function storeAvatar(Request $request, Employee $employee): void
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $disk = config('filesystems.default', 'local');
        if ($employee->avatar_path && Storage::disk($disk)->exists($employee->avatar_path)) {
            Storage::disk($disk)->delete($employee->avatar_path);
        }

        $path = \App\Support\ImageOptimizer::storeAvatar(
            $request->file('avatar'),
            'avatars/employees',
            $disk,
            'emp-'.$employee->id.'-'.now()->format('YmdHis')
        );
        $employee->update(['avatar_path' => $path]);
    }

    private function streamAvatar(Employee $employee): StreamedResponse
    {
        $path = $employee->avatar_path ?: $employee->user?->avatar_path;
        abort_unless($path, 404);

        $disk = config('filesystems.default', 'local');
        if (! Storage::disk($disk)->exists($path)) {
            $disk = 'local';
            abort_unless(Storage::disk($disk)->exists($path), 404);
        }

        return Storage::disk($disk)->response($path);
    }

    private function renderProfile(Employee $employee, string $mode, bool $canViewPay): View
    {
        $employee->loadMissing(['activeContract', 'reportsTo', 'directReports', 'workSchedule', 'documents.requirement', 'user']);

        $contract = $employee->activeContract;
        $basicSalary = $canViewPay ? (float) ($contract?->basic_salary ?? 0) : 0.0;
        $allowances = $canViewPay
            ? ((float) ($contract?->housing_allowance ?? 0)
                + (float) ($contract?->transport_allowance ?? 0)
                + (float) ($contract?->other_taxable_allowances ?? 0)
                + (float) ($contract?->non_taxable_allowances ?? 0))
            : 0.0;
        $monthlyGross = $basicSalary + $allowances;
        $basicPct = $monthlyGross > 0 ? (int) round(($basicSalary / $monthlyGross) * 100) : 100;

        $activeLoanBalance = $canViewPay
            ? (float) EmployeeLoan::query()->where('employee_id', $employee->id)->whereIn('status', ['active', 'approved'])->sum('balance')
            : 0.0;

        $recentPayslips = $canViewPay
            ? PayrollItem::query()
                ->where('employee_id', $employee->id)
                ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
                ->with('payrollRun')
                ->latest('id')
                ->limit(6)
                ->get()
            : collect();

        $leaveRequests = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->limit(6)
            ->get();

        $loans = $canViewPay
            ? EmployeeLoan::query()->where('employee_id', $employee->id)->latest('id')->limit(6)->get()
            : collect();

        $contracts = ContractDocument::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['sent', 'accepted'])
            ->latest()
            ->get();

        $hasSignedContract = $contracts->contains('status', 'accepted');
        $completeness = $employee->profileCompleteness($hasSignedContract);

        $managers = $mode === 'admin'
            ? Employee::query()->where('status', 'active')->where('id', '!=', $employee->id)->orderBy('first_name')->get()
            : collect();

        $schedules = $mode === 'admin'
            ? WorkSchedule::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        $avatarUrl = $employee->hasPhoto()
            ? ($mode === 'admin' ? route('employees.avatar.show', $employee) : route('portal.profile.avatar.show'))
            : null;

        $company = Tenant::company();

        return view('employees.profile', compact(
            'employee',
            'company',
            'mode',
            'canViewPay',
            'contract',
            'basicSalary',
            'allowances',
            'monthlyGross',
            'basicPct',
            'activeLoanBalance',
            'recentPayslips',
            'leaveRequests',
            'loans',
            'contracts',
            'completeness',
            'managers',
            'schedules',
            'avatarUrl',
        ));
    }
}
