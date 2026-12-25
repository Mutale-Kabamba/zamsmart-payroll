<?php

namespace Tests\Feature;

use App\Mail\TeamInviteMail;
use App\Models\ActivityLog;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 1: Admin vs HR / Accountant permissions and the employer Team page. */
class TeamRolesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
    }

    public function test_hr_works_on_people_and_prepares_payroll_but_cannot_approve_or_change_settings(): void
    {
        Storage::fake('local');

        foreach (['/dashboard', '/employees', '/employees/create', '/documents', '/payroll', '/leave', '/settings'] as $url) {
            $this->actingAs($this->hr)->get($url)->assertOk();
        }

        $this->actingAs($this->hr)->post('/payroll', ['period' => '2027-01'])->assertRedirect();
        $run = PayrollRun::where('period', '2027-01')->firstOrFail();
        $this->assertSame($this->hr->id, $run->created_by);

        $this->actingAs($this->hr)->get(route('payroll.show', $run))
            ->assertOk()
            ->assertSee('An admin approves')
            ->assertDontSee('Approve & Lock Payroll');
        $this->actingAs($this->hr)->get(route('payroll.export', [$run, 'zra-paye']))->assertOk();

        $this->actingAs($this->hr)->post(route('payroll.approve', $run))->assertForbidden();
        $this->actingAs($this->hr)->post(route('payroll.mark-paid', $run))->assertForbidden();
        $this->actingAs($this->hr)->post(route('settings.company.update'), ['name' => 'Hijack', 'wcfcb_rate' => 0.01, 'pay_day' => 1])->assertForbidden();
        $this->actingAs($this->hr)->get(route('settings.team.index'))->assertForbidden();
        $this->actingAs($this->hr)->get('/settings')->assertDontSee('Save Company Profile')->assertDontSee('Team &amp; access', false);

        // The admin approves the HR-prepared run, even with dual approval on.
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->assertSame('approved', $run->fresh()->status);
    }

    public function test_employees_and_super_admin_cannot_reach_the_team_page(): void
    {
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $super = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($employee)->get(route('settings.team.index'))->assertForbidden();
        // The super admin has no employer workspace: they are sent back to the platform console.
        $this->assertContains($this->actingAs($super)->get(route('settings.team.index'))->status(), [302, 403]);
        $this->actingAs($employee)->get('/payroll')->assertForbidden();
    }

    public function test_admin_invites_a_colleague_who_sets_their_own_password(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)->get(route('settings.team.index'))->assertOk()->assertSee($this->hr->name);

        $this->actingAs($this->admin)->post(route('settings.team.store'), [
            'name' => 'Bwalya Accounts',
            'email' => 'accounts@zamsmart.co.zm',
            'job_title' => 'Accountant',
            'role' => 'hr',
        ])->assertSessionHasNoErrors();

        $member = User::where('email', 'accounts@zamsmart.co.zm')->firstOrFail();
        $this->assertSame(User::ROLE_HR, $member->role);
        $this->assertSame($this->admin->company_profile_id, $member->company_profile_id);
        $this->assertSame($this->admin->id, $member->invited_by);
        Mail::assertSent(TeamInviteMail::class, fn ($mail) => $mail->hasTo('accounts@zamsmart.co.zm'));

        // Super admin role can never be granted from the team page.
        $this->actingAs($this->admin)->post(route('settings.team.store'), [
            'name' => 'Sneaky', 'email' => 'sneaky@zamsmart.co.zm', 'role' => 'super_admin',
        ])->assertSessionHasErrors('role');
    }

    public function test_last_admin_cannot_be_removed_or_demoted_and_self_changes_are_blocked(): void
    {
        $this->actingAs($this->admin)->post(route('settings.team.deactivate', $this->admin))->assertSessionHasErrors('team');
        $this->actingAs($this->admin)->patch(route('settings.team.update', $this->admin), ['role' => 'hr'])->assertSessionHasErrors('team');

        // Promote HR to admin, then that admin can't demote the original admin below one active admin… but two exist now.
        $this->actingAs($this->admin)->patch(route('settings.team.update', $this->hr), ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_ADMIN, $this->hr->fresh()->role);
        $this->actingAs($this->hr->fresh())->patch(route('settings.team.update', $this->admin), ['role' => 'hr'])->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_HR, $this->admin->fresh()->role);
    }

    public function test_removed_member_is_signed_out_and_cannot_sign_in(): void
    {
        $this->actingAs($this->admin)->post(route('settings.team.deactivate', $this->hr))->assertSessionHasNoErrors();
        $this->assertNotNull($this->hr->fresh()->deactivated_at);

        $this->actingAs($this->hr->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'hr@zamsmart.co.zm', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->post(route('settings.team.reactivate', $this->hr))->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => 'hr@zamsmart.co.zm', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_team_pages_cannot_touch_another_employers_users(): void
    {
        $otherOwner = User::where('email', 'owner@kafuevalley.example')->firstOrFail();

        $this->actingAs($this->admin)->post(route('settings.team.deactivate', $otherOwner))->assertNotFound();
        $this->actingAs($this->admin)->patch(route('settings.team.update', $otherOwner), ['role' => 'hr'])->assertNotFound();
        $this->assertNull($otherOwner->fresh()->deactivated_at);
    }

    public function test_employer_activity_is_never_shown_in_the_platform_log(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->post(route('settings.team.store'), [
            'name' => 'Private Person', 'email' => 'private@zamsmart.co.zm', 'role' => 'hr',
        ]);

        $entry = ActivityLog::where('area', 'team')->firstOrFail();
        $this->assertSame($this->admin->company_profile_id, $entry->company_profile_id);

        $super = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
        $this->post('/logout');
        $this->actingAs($super)->get(route('platform.activity'))->assertOk()->assertDontSee('Private Person');
        $this->actingAs($super)->get(route('platform.dashboard'))->assertOk()->assertDontSee('Private Person');
    }
}
