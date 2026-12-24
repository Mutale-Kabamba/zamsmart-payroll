<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_profile_renders_and_updates_with_avatar_and_password(): void
    {
        Storage::fake('local');

        $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first()
            ?? User::create([
                'name' => 'ZamSmart Operator',
                'email' => 'super@zamsmart.co.zm',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
            ]);

        $this->actingAs($superAdmin)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Super Admin Scope')
            ->assertSee('Zero Operational Access');

        $avatar = UploadedFile::fake()->image('avatar.png', 200, 200);
        $this->actingAs($superAdmin)->patch(route('profile.update'), [
            'name' => 'ZamSmart Chief Operator',
            'email' => $superAdmin->email,
            'phone' => '260977000111',
            'job_title' => 'Lead Verification Officer',
            'avatar' => $avatar,
        ])->assertRedirect();

        $superAdmin->refresh();
        $this->assertEquals('ZamSmart Chief Operator', $superAdmin->name);
        $this->assertEquals('Lead Verification Officer', $superAdmin->job_title);
        $this->assertNotNull($superAdmin->avatar_path);
        Storage::disk('local')->assertExists($superAdmin->avatar_path);

        $this->actingAs($superAdmin)->get(route('profile.avatar'))->assertOk();

        // Password update requires valid current password
        $this->actingAs($superAdmin)->patch(route('profile.password'), [
            'current_password' => 'wrong-pass',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($superAdmin)->patch(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('NewPass1234', $superAdmin->fresh()->password));
    }

    public function test_employer_admin_profile_shows_organization_details_and_updates(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Employer Admin')
            ->assertSee('Organization');

        $this->actingAs($admin)->patch(route('profile.update'), [
            'name' => 'Chanda Mulenga',
            'email' => $admin->email,
            'phone' => '260966123456',
            'job_title' => 'Head of People & Payroll',
        ])->assertRedirect();

        $this->assertEquals('Chanda Mulenga', $admin->fresh()->name);
        $this->assertEquals('Head of People & Payroll', $admin->fresh()->job_title);
    }

    public function test_employee_profile_shows_employment_record_and_syncs_contact_info(): void
    {
        $employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($employeeUser)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Employment Record')
            ->assertSee($employeeUser->employee->staff_no);

        $this->actingAs($employeeUser)->patch(route('profile.update'), [
            'name' => 'Mwansa K. Banda',
            'email' => 'mwansa@zamsmart.co.zm',
            'phone' => '260977999888',
            'job_title' => 'CEO', // Should be ignored for employee role
        ])->assertRedirect();

        $employeeUser->refresh();
        $this->assertEquals('Mwansa K. Banda', $employeeUser->name);
        $this->assertNull($employeeUser->job_title);
        $this->assertEquals('260977999888', $employeeUser->employee->fresh()->whatsapp_phone);
    }
}
