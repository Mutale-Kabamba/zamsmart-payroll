<?php

namespace App\Http\Controllers;

use App\Mail\TeamInviteMail;
use App\Models\ActivityLog;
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
        $members = User::query()
            ->where('company_profile_id', Tenant::id())
            ->whereIn('role', array_keys(User::TEAM_ROLES))
            ->orderByRaw('deactivated_at IS NOT NULL')
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('admin.settings.team', ['members' => $members, 'roles' => User::TEAM_ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'job_title' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys(User::TEAM_ROLES))],
        ], [
            'email.unique' => 'Someone already uses this email on ZamSmart. Ask them to use a different work email.',
        ]);

        $member = User::create([
            ...$data,
            'password' => Str::password(32),
            'company_profile_id' => Tenant::id(),
            'invited_by' => $request->user()->id,
        ]);

        $this->sendInvite($member, $request->user());
        ActivityLog::record('team', "Invited {$member->name} as {$member->roleLabel()}", route('settings.team.index'));

        return back()->with('success', "Invitation sent to {$member->email}. They'll create their own password from the email.");
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $this->ensureTeamMember($member);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::TEAM_ROLES))]]);

        if ($member->is($request->user())) {
            return back()->withErrors(['team' => 'You cannot change your own role. Ask another admin.']);
        }
        if ($member->isAdmin() && $data['role'] !== User::ROLE_ADMIN && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['team' => 'Your company needs at least one active admin.']);
        }

        $member->update(['role' => $data['role']]);
        ActivityLog::record('team', "Changed {$member->name}'s role to {$member->roleLabel()}", route('settings.team.index'));

        return back()->with('success', "{$member->name} is now {$member->roleLabel()}.");
    }

    public function deactivate(Request $request, User $member): RedirectResponse
    {
        $this->ensureTeamMember($member);

        if ($member->is($request->user())) {
            return back()->withErrors(['team' => 'You cannot remove your own access.']);
        }
        if ($member->isAdmin() && ! $member->deactivated_at && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['team' => 'Your company needs at least one active admin.']);
        }

        $member->forceFill(['deactivated_at' => now()])->save();
        ActivityLog::record('team', "Removed access for {$member->name}", route('settings.team.index'));

        return back()->with('success', "{$member->name} can no longer sign in.");
    }

    public function reactivate(User $member): RedirectResponse
    {
        $this->ensureTeamMember($member);

        $member->forceFill(['deactivated_at' => null])->save();
        ActivityLog::record('team', "Restored access for {$member->name}", route('settings.team.index'));

        return back()->with('success', "{$member->name} can sign in again.");
    }

    public function resendInvite(Request $request, User $member): RedirectResponse
    {
        $this->ensureTeamMember($member);
        abort_if($member->deactivated_at, 422, 'Restore access before resending the invitation.');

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

    /** Team members are users of the signed-in admin's company with a back-office role. */
    private function ensureTeamMember(User $member): void
    {
        abort_unless(
            $member->company_profile_id === Tenant::id() && array_key_exists($member->role, User::TEAM_ROLES),
            404
        );
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('company_profile_id', Tenant::id())
            ->where('role', User::ROLE_ADMIN)
            ->whereNull('deactivated_at')
            ->count();
    }
}
