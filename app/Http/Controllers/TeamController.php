<?php

namespace App\Http\Controllers;

use App\Mail\CompanyAccessGrantedMail;
use App\Mail\TeamInviteMail;
use App\Models\ActivityLog;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Employer team: admins (Director / Manager / Founder) and HR / Accountants.
 * Only admins manage the team; the last active admin can never be removed or demoted.
 */
class TeamController extends Controller
{
    public function index(): View
    {
        // Role and access shown are this company's membership, not the member's active company.
        $members = User::query()
            ->join('company_user', 'company_user.user_id', '=', 'users.id')
            ->where('company_user.company_profile_id', Tenant::id())
            ->select('users.*', 'company_user.role as role')
            ->selectRaw('coalesce(company_user.deactivated_at, users.deactivated_at) as deactivated_at')
            ->orderByRaw('coalesce(company_user.deactivated_at, users.deactivated_at) IS NOT NULL')
            ->orderByRaw("CASE company_user.role WHEN 'admin' THEN 0 ELSE 1 END")
            ->orderBy('users.name')
            ->get();

        return view('admin.settings.team', ['members' => $members, 'roles' => User::TEAM_ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys(User::TEAM_ROLES))],
        ]);
        $company = Tenant::company();

        // Someone already on ZamSmart, e.g. an accountant serving several employers: give them access here too.
        if ($existing = User::where('email', $data['email'])->first()) {
            if (! $existing->memberships()->exists()) {
                return back()->withErrors(['email' => 'Someone already uses this email on ZamSmart. Ask them to use a different work email.'])->withInput();
            }
            if ($existing->memberships()->where('company_profile_id', $company->id)->exists()) {
                return back()->withErrors(['email' => "{$existing->name} is already on your team."])->withInput();
            }

            CompanyMembership::create([
                'user_id' => $existing->id,
                'company_profile_id' => $company->id,
                'role' => $data['role'],
                'invited_by' => $request->user()->id,
            ]);
            try {
                Mail::to($existing->email)->send(new CompanyAccessGrantedMail($existing, $request->user(), $company->name, User::TEAM_ROLES[$data['role']]));
            } catch (Throwable $e) {
                Log::warning('Company access email failed', ['user' => $existing->id, 'error' => $e->getMessage()]);
            }
            ActivityLog::record('team', "Gave {$existing->name} access as ".User::TEAM_ROLES[$data['role']], route('settings.team.index'));

            return back()->with('success', "{$existing->name} already has a ZamSmart login. They can now switch to {$company->name} from the company menu.");
        }

        $member = User::create([
            ...$data,
            'password' => Str::password(32),
            'company_profile_id' => $company->id,
            'invited_by' => $request->user()->id,
        ]);

        $this->sendInvite($member, $request->user());
        ActivityLog::record('team', "Invited {$member->name} as {$member->roleLabel()}", route('settings.team.index'));

        return back()->with('success', "Invitation sent to {$member->email}. They'll create their own password from the email.");
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $membership = $this->membershipOf($member);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::TEAM_ROLES))]]);

        if ($member->is($request->user())) {
            return back()->withErrors(['team' => 'You cannot change your own role. Ask another admin.']);
        }
        if ($membership->role === User::ROLE_ADMIN && $data['role'] !== User::ROLE_ADMIN && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['team' => 'Your company needs at least one active admin.']);
        }

        $membership->update(['role' => $data['role']]);
        if ($member->company_profile_id === Tenant::id()) {
            $member->update(['role' => $data['role']]);
        }
        $label = User::TEAM_ROLES[$data['role']];
        ActivityLog::record('team', "Changed {$member->name}'s role to {$label}", route('settings.team.index'));

        return back()->with('success', "{$member->name} is now {$label}.");
    }

    /** A colleague lost their phone: clears their authenticator so they set it up again at next sign-in. */
    public function resetTwoFactor(Request $request, User $member): RedirectResponse
    {
        $this->membershipOf($member);

        if ($member->is($request->user())) {
            return back()->withErrors(['team' => 'Manage your own two-factor sign-in from your profile.']);
        }

        $member->disableTwoFactor();
        ActivityLog::record('team', "Reset two-factor sign-in for {$member->name}", route('settings.team.index'));

        return back()->with('success', "{$member->name} will set up two-factor sign-in again the next time they sign in.");
    }

    public function deactivate(Request $request, User $member): RedirectResponse
    {
        $membership = $this->membershipOf($member);

        if ($member->is($request->user())) {
            return back()->withErrors(['team' => 'You cannot remove your own access.']);
        }
        if ($membership->role === User::ROLE_ADMIN && $membership->isActive() && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['team' => 'Your company needs at least one active admin.']);
        }

        $membership->update(['deactivated_at' => now()]);

        // If this was the company they have open, move them to another employer they serve, or lock the login.
        if ($member->company_profile_id === Tenant::id()) {
            $next = $member->memberships()->whereNull('deactivated_at')->with('company')->get()
                ->first(fn (CompanyMembership $m) => $m->company?->isApproved());
            $next
                ? $member->forceFill(['company_profile_id' => $next->company_profile_id, 'role' => $next->role])->save()
                : $member->forceFill(['deactivated_at' => now()])->save();
        }
        ActivityLog::record('team', "Removed access for {$member->name}", route('settings.team.index'));

        return back()->with('success', "{$member->name} can no longer sign in to this company.");
    }

    public function reactivate(User $member): RedirectResponse
    {
        $membership = $this->membershipOf($member);
        $membership->update(['deactivated_at' => null]);

        // A login locked because this was their last company opens again, here.
        if ($member->deactivated_at) {
            $member->forceFill(['deactivated_at' => null, 'company_profile_id' => Tenant::id(), 'role' => $membership->role])->save();
        }
        ActivityLog::record('team', "Restored access for {$member->name}", route('settings.team.index'));

        return back()->with('success', "{$member->name} can sign in again.");
    }

    public function resendInvite(Request $request, User $member): RedirectResponse
    {
        abort_unless($this->membershipOf($member)->isActive() && ! $member->deactivated_at, 422, 'Restore access before resending the invitation.');

        $this->sendInvite($member, $request->user());

        return back()->with('success', "A new invitation link was sent to {$member->email}.");
    }

    private function sendInvite(User $member, User $inviter): void
    {
        $token = Password::broker('invites')->createToken($member);
        $url = route('password.set', ['token' => $token, 'email' => $member->email]);

        try {
            Mail::to($member->email)->send(new TeamInviteMail($member, $inviter, $url));
        } catch (Throwable $e) {
            Log::warning('Team invite email failed', ['user' => $member->id, 'error' => $e->getMessage()]);
        }
    }

    /** The member's access to the signed-in admin's company; 404 for anyone else. */
    private function membershipOf(User $member): CompanyMembership
    {
        return CompanyMembership::where('user_id', $member->id)->where('company_profile_id', Tenant::id())->firstOrFail();
    }

    private function activeAdminCount(): int
    {
        return User::staffOf(Tenant::id(), User::ROLE_ADMIN)->count();
    }
}
