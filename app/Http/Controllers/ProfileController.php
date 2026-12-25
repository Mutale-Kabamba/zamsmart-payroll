<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();
        $user->load('company');

        $layout = $user->isSuperAdmin() ? 'layouts.platform' : 'layouts.app';
        $stats = [];
        $employee = null;

        if ($user->isSuperAdmin()) {
            $activeRule = rescue(
                fn () => StatutoryRuleVersion::activeForDate(now()->toDateString()),
                null,
                report: false,
            );

            $stats = [
                'pending_employers' => CompanyProfile::where('status', 'pending')->count(),
                'approved_employers' => CompanyProfile::where('status', 'approved')->count(),
                'active_rule' => $activeRule?->name ?? 'Configured',
            ];
        } elseif ($user->isEmployerStaff()) {
            $companyId = $user->company_profile_id;
            $latestRun = PayrollRun::query()
                ->when($companyId, fn ($q) => $q->where('company_profile_id', $companyId))
                ->orderByDesc('period')
                ->first();

            $stats = [
                'active_employees' => Employee::query()
                    ->when($companyId, fn ($q) => $q->where('company_profile_id', $companyId))
                    ->where('status', 'active')
                    ->count(),
                'latest_period' => $latestRun?->period ?? 'None yet',
                'latest_status' => $latestRun ? strtoupper($latestRun->status) : '—',
                'pending_doc_reviews' => EmployeeDocument::query()
                    ->where('status', 'uploaded')
                    ->whereHas('employee', fn ($q) => $companyId ? $q->where('company_profile_id', $companyId) : $q)
                    ->count(),
            ];
        } else {
            $employee = $user->employee()->with(['activeContract', 'documents'])->first();
            $payslipCount = $employee
                ? PayrollItem::where('employee_id', $employee->id)
                    ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
                    ->count()
                : 0;
            $pendingDocs = $employee
                ? $employee->documents->filter(fn ($d) => $d->isPendingAction())->count()
                : 0;

            $stats = [
                'leave_balance' => $employee ? number_format((float) $employee->annual_leave_balance, 1).' days' : '—',
                'payslips_count' => $payslipCount,
                'pending_docs' => $pendingDocs,
                'contract_type' => $employee?->activeContract
                    ? ucwords(str_replace('_', ' ', $employee->activeContract->contract_type))
                    : '—',
            ];
        }

        return view('profile.show', compact('user', 'layout', 'stats', 'employee'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $avatarPath = $user->avatar_path;

        if ($request->boolean('remove_avatar') && $avatarPath) {
            if (Storage::disk('local')->exists($avatarPath)) {
                Storage::disk('local')->delete($avatarPath);
            }
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            if ($avatarPath && Storage::disk('local')->exists($avatarPath)) {
                Storage::disk('local')->delete($avatarPath);
            }
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'user-'.$user->id.'-'.now()->format('YmdHis').'-'.Str::random(5).'.'.$ext;
            $avatarPath = $file->storeAs('avatars', $filename, 'local');
        }

        $update = [
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            'avatar_path' => $avatarPath,
        ];

        // Employees' official job title is managed by HR; Super Admin & Employer Admin can update theirs
        if ($user->isSuperAdmin() || $user->isEmployerStaff()) {
            $update['job_title'] = isset($data['job_title']) && trim((string) $data['job_title']) !== '' ? trim((string) $data['job_title']) : null;
        }

        $emailChanged = strcasecmp($update['email'], (string) $user->email) !== 0;
        if ($emailChanged && config('auth.verification.required')) {
            $update['email_verified_at'] = null;
        }

        $user->forceFill($update)->save();

        if ($emailChanged && $user->needsEmailVerification()) {
            app(\App\Services\EmployerOnboardingService::class)->sendVerificationLink($user);
        }

        // Keep linked employee's email & WhatsApp phone in sync if employee updates their profile
        if (! $user->isSuperAdmin() && ! $user->isEmployerStaff() && $user->employee) {
            $user->employee->update([
                'email' => $user->email,
                'whatsapp_phone' => $user->phone ?: $user->employee->whatsapp_phone,
            ]);
        }

        if ($user->needsEmailVerification()) {
            return redirect()->route('verification.notice')->with('success', "Profile updated. We've sent a confirmation link to {$user->email}.");
        }

        return back()->with('success', 'Your profile details have been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        return back()->with('success', 'Your password has been updated successfully.');
    }

    public function avatar(): BinaryFileResponse
    {
        $user = Auth::user();
        if (! $user->avatar_path || ! Storage::disk('local')->exists($user->avatar_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($user->avatar_path));
    }
}
