<?php

namespace Tests\Feature;

use App\Mail\CompanyAccessGrantedMail;
use App\Models\CompanyMembership;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MultiCompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $adminA;

    private User $accountant;

    private CompanyProfile $companyA;

    private CompanyProfile $companyB;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();

        $this->adminA = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->accountant = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->companyA = $this->adminA->company;

        $this->companyB = CompanyProfile::create([
            'name' => 'Second Employer Ltd', 'tpin' => '2000000001', 'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28, 'wcfcb_rate' => 0.015, 'email' => 'office@second.example',
        ]);
        $this->companyB->seedDefaults();
        $this->adminB = User::create([
            'name' => 'B Admin', 'email' => 'admin@second.example', 'password' => 'password',
            'role' => User::ROLE_ADMIN, 'company_profile_id' => $this->companyB->id,
        ]);
        $this->adminB->markEmailAsVerified();
        Tenant::run($this->companyB, fn () => Employee::create([
            'staff_no' => 'B-001', 'first_name' => 'Bwalya', 'last_name' => 'Secondco', 'job_title' => 'Clerk',
            'hire_date' => '2025-01-01', 'status' => 'active',
        ]));
    }

    private function grantAccountantAccessToB(string $role = User::ROLE_HR): void
    {
        $this->actingAs($this->adminB)->post(route('settings.team.store'), [
            'name' => 'Ignored', 'email' => $this->accountant->email, 'role' => $role,
        ])->assertSessionHasNoErrors();
    }

    public function test_existing_users_are_added_to_another_company_instead_of_rejected(): void
    {
        $this->assertTrue($this->accountant->memberships()->where('company_profile_id', $this->companyA->id)->exists(), 'Backfilled / synced membership.');

        $this->grantAccountantAccessToB();

        $this->assertDatabaseHas('company_user', ['user_id' => $this->accountant->id, 'company_profile_id' => $this->companyB->id, 'role' => 'hr']);
        $this->assertSame($this->companyA->id, $this->accountant->fresh()->company_profile_id, 'Active company does not change.');
        Mail::assertSent(CompanyAccessGrantedMail::class, fn ($m) => $m->hasTo($this->accountant->email));

        // Twice is refused; an employee login cannot be pulled into a team.
        $this->actingAs($this->adminB)->post(route('settings.team.store'), ['name' => 'x', 'email' => $this->accountant->email, 'role' => 'hr'])->assertSessionHasErrors('email');
        $this->actingAs($this->adminB)->post(route('settings.team.store'), ['name' => 'x', 'email' => 'mwansa@zamsmart.co.zm', 'role' => 'hr'])->assertSessionHasErrors('email');
        $this->actingAs($this->adminB)->post(route('settings.team.store'), ['name' => 'x', 'email' => 'superadmin@zamsmart.co.zm', 'role' => 'hr'])->assertSessionHasErrors('email');
    }

    public function test_switching_changes_data_role_and_back(): void
    {
        $this->grantAccountantAccessToB(User::ROLE_ADMIN);
        $accountant = $this->accountant->fresh();

        $this->actingAs($accountant)->get(route('employees.index'))->assertOk()->assertDontSee('Secondco');
        $this->actingAs($accountant)->get(route('dashboard'))->assertSee('2 companies')->assertSee('Second Employer Ltd');

        $this->actingAs($accountant)->post(route('companies.switch', $this->companyB))->assertRedirect(route('dashboard'));
        $accountant->refresh();
        $this->assertSame($this->companyB->id, $accountant->company_profile_id);
        $this->assertSame(User::ROLE_ADMIN, $accountant->role, 'Role follows the membership.');
        $this->assertTrue($accountant->can('manage-team'));

        $this->actingAs($accountant)->get(route('employees.index'))->assertOk()->assertSee('Secondco');
        $search = $this->actingAs($accountant)->getJson(route('search', ['q' => 'Secondco']))->json('results');
        $this->assertNotEmpty($search);

        $this->actingAs($accountant)->post(route('companies.switch', $this->companyA));
        $accountant->refresh();
        $this->assertSame(User::ROLE_HR, $accountant->role);
        $this->assertFalse($accountant->can('manage-team'));
        $this->actingAs($accountant)->get(route('employees.index'))->assertDontSee('Secondco');
    }

    public function test_cannot_switch_to_a_company_without_membership_or_not_approved(): void
    {
        $this->actingAs($this->accountant)->post(route('companies.switch', $this->companyB))->assertForbidden();
        $this->assertSame($this->companyA->id, $this->accountant->fresh()->company_profile_id);

        $this->grantAccountantAccessToB();
        $this->companyB->update(['status' => CompanyProfile::STATUS_PENDING]);
        $this->actingAs($this->accountant)->post(route('companies.switch', $this->companyB))->assertForbidden();

        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->first();
        $this->actingAs($employee)->post(route('companies.switch', $this->companyA))->assertForbidden();
    }

    public function test_my_companies_overview_summarises_each_employer(): void
    {
        $this->grantAccountantAccessToB();

        $this->actingAs($this->accountant)->get(route('companies.index'))->assertOk()
            ->assertSee($this->companyA->name)->assertSee('Second Employer Ltd')->assertSee('Open now')->assertSee('Switch to Second Employer Ltd');
    }

    public function test_removing_access_in_one_company_keeps_the_other(): void
    {
        $this->grantAccountantAccessToB();
        $accountant = $this->accountant->fresh();
        $accountant->switchCompany($this->companyB);

        // Company B removes them while B is open: they land back in A and can still sign in.
        $this->actingAs($this->adminB)->post(route('settings.team.deactivate', $accountant))->assertSessionHasNoErrors();
        $accountant->refresh();
        $this->assertNull($accountant->deactivated_at);
        $this->assertSame($this->companyA->id, $accountant->company_profile_id);
        $this->assertSame(User::ROLE_HR, $accountant->role);

        // B's team page still lists them as removed; A's page shows them active.
        $this->actingAs($this->adminB)->get(route('settings.team.index'))->assertSee($accountant->email);
        $this->assertNotNull(CompanyMembership::where('user_id', $accountant->id)->where('company_profile_id', $this->companyB->id)->value('deactivated_at'));
        $this->actingAs($accountant)->post(route('companies.switch', $this->companyB))->assertForbidden();

        // Company A then removes them: no company left, the login is locked.
        $this->actingAs($this->adminA)->post(route('settings.team.deactivate', $accountant))->assertSessionHasNoErrors();
        $this->assertNotNull($accountant->fresh()->deactivated_at);

        // Restoring in A opens the login again.
        $this->actingAs($this->adminA)->post(route('settings.team.reactivate', $accountant));
        $this->assertNull($accountant->fresh()->deactivated_at);
    }

    public function test_an_admin_of_two_companies_counts_for_dual_approval_in_both(): void
    {
        // adminB also becomes an admin of A, but keeps B open.
        $this->actingAs($this->adminA)->post(route('settings.team.store'), ['name' => 'x', 'email' => $this->adminB->email, 'role' => 'admin'])->assertSessionHasNoErrors();

        $this->assertSame(2, User::staffOf($this->companyA->id, User::ROLE_ADMIN)->count());
        $this->assertSame(1, User::staffOf($this->companyB->id, User::ROLE_ADMIN)->count());

        // A cannot demote adminB from another company's team page.
        $this->actingAs($this->adminB)->patch(route('settings.team.update', $this->accountant), ['role' => 'admin'])->assertNotFound();
    }
}
