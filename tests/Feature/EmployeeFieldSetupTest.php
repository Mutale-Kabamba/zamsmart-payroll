<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\EmployeeImportService;
use App\Support\EmployeeFieldSetup;
use App\Support\Spreadsheet;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeFieldSetupTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Chongwe Secondary School',
            'status' => CompanyProfile::STATUS_APPROVED,
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
    }

    public function test_dashboard_shows_first_time_setup_banner_until_completed(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Configure Setup');

        $this->actingAs($this->admin)
            ->get(route('settings.onboarding.index'))
            ->assertOk()
            ->assertSee('Government / School (Teachers)');
    }

    public function test_government_school_preset_builds_custom_excel_template(): void
    {
        $this->actingAs($this->admin)
            ->post(route('settings.onboarding.preset'), ['preset' => 'government_school'])
            ->assertRedirect();

        $this->company->refresh();
        $fields = EmployeeFieldSetup::templateFields($this->company);

        $this->assertArrayHasKey('tpin', $fields);
        $this->assertTrue($fields['tpin']['required']);
        $this->assertSame('Employee / TS Number', $fields['staff_no']['label']);
        $this->assertArrayHasKey('custom:teaching_subject', $fields);
        $this->assertArrayNotHasKey('gratuity_percent', $fields);

        $tmp = tempnam(sys_get_temp_dir(), 'zst').'.xlsx';
        app(EmployeeImportService::class)->writeTemplate($tmp);

        $rows = Spreadsheet::read(new UploadedFile($tmp, 'template.xlsx', null, null, true), 10);
        $headers = $rows[0];

        $this->assertContains('Employee / TS Number *', $headers);
        $this->assertContains('TPIN *', $headers);
        $this->assertContains('NRC *', $headers);
        $this->assertContains('Teaching Subject / Specialty', $headers);
        $this->assertNotContains('Gratuity %', $headers);

        @unlink($tmp);
    }

    public function test_saving_fields_locks_core_fields_and_completes_onboarding(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('settings.onboarding.fields'), [
                'fields' => [
                    'staff_no' => ['enabled' => '1', 'required' => '1', 'label' => 'TS No'],
                    'tpin' => ['enabled' => '1', 'required' => '1', 'label' => 'TPIN'],
                    'nrc_number' => ['enabled' => '1', 'required' => '1', 'label' => 'NRC'],
                    // Intentionally omit first_name, last_name, basic_salary to verify they stay locked ON.
                ],
                'custom_fields' => [
                    ['label' => 'Station Code', 'example' => 'LSK-01', 'required' => '1'],
                ],
            ])
            ->assertRedirect();

        $this->company->refresh();
        $this->assertNotNull($this->company->onboarding_completed_at);

        $fields = EmployeeFieldSetup::templateFields($this->company);
        $this->assertArrayHasKey('first_name', $fields);
        $this->assertArrayHasKey('last_name', $fields);
        $this->assertArrayHasKey('basic_salary', $fields);
        $this->assertTrue($fields['first_name']['required']);
        $this->assertArrayHasKey('custom:station_code', $fields);
        $this->assertArrayNotHasKey('housing_allowance', $fields);
    }

    public function test_hr_role_can_access_all_three_data_and_template_tabs_and_sidebar_link(): void
    {
        $hr = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => 'hr',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($hr)
            ->get(route('settings.employee-setup'))
            ->assertRedirect(route('settings.onboarding.index'));

        foreach (['fields', 'template', 'documents'] as $tab) {
            $this->actingAs($hr)
                ->get(route('settings.onboarding.index', ['tab' => $tab]))
                ->assertOk()
                ->assertSee('Data &amp; Templates', false);
        }
    }
}
