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

class SmartTemplateBuilderTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Kabwe High School',
            'status' => CompanyProfile::STATUS_APPROVED,
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->hr = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => 'hr',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
    }

    public function test_analyze_csv_detects_custom_columns_and_flags_missing_mandatory_and_statutory_fields(): void
    {
        $csv = "First Name,Last Name,TS Number,TPIN,NRC,Teaching Subject,Salary Scale\n"
             ."Chileshe,Banda,TS-1001,1001234567,123456/10/1,Mathematics,J10\n";

        $file = UploadedFile::fake()->createWithContent('teachers.csv', $csv);

        $response = $this->actingAs($this->hr)
            ->post(route('settings.onboarding.analyze-template'), ['template_file' => $file]);

        $response->assertOk()
            ->assertSee('Missing Mandatory Payroll Fields')
            ->assertSee('Basic salary')
            ->assertSee('Recommended Zambian Statutory Fields Missing')
            ->assertSee('Add NAPSA SSN')
            ->assertSee('Add NHIMA No')
            ->assertSee('Teaching Subject')
            ->assertSee('Salary Scale');
    }

    public function test_build_and_lock_template_and_admin_only_unlock(): void
    {
        $this->actingAs($this->hr)
            ->post(route('settings.onboarding.build-template'), [
                'matched' => [
                    'first_name' => ['enabled' => '1', 'required' => '1', 'label' => 'First name'],
                    'last_name' => ['enabled' => '1', 'required' => '1', 'label' => 'Last name'],
                    'basic_salary' => ['enabled' => '1', 'required' => '1', 'label' => 'Basic salary'],
                    'staff_no' => ['enabled' => '1', 'required' => '1', 'label' => 'TS Number'],
                    'tpin' => ['enabled' => '1', 'required' => '1', 'label' => 'TPIN'],
                    'nrc_number' => ['enabled' => '1', 'required' => '1', 'label' => 'NRC'],
                ],
                'add_statutory' => ['napsa_ssn', 'nhima_number'],
                'custom' => [
                    ['include' => '1', 'key' => 'teaching_subject', 'label' => 'Teaching Subject', 'example' => 'Physics', 'required' => '1'],
                    ['include' => '0', 'key' => 'ignored_col', 'label' => 'Ignored Column', 'example' => ''],
                ],
            ])
            ->assertRedirect(route('settings.onboarding.index', ['tab' => 'template']));

        $this->company->refresh();
        $this->assertNotNull($this->company->template_locked_at);
        $this->assertNotNull($this->company->onboarding_completed_at);

        $fields = EmployeeFieldSetup::templateFields($this->company);
        $this->assertArrayHasKey('napsa_ssn', $fields);
        $this->assertArrayHasKey('nhima_number', $fields);
        $this->assertArrayHasKey('custom:teaching_subject', $fields);
        $this->assertArrayNotHasKey('custom:ignored_col', $fields);
        $this->assertSame('TS Number', $fields['staff_no']['label']);

        // Generated Excel template reflects the locked setup.
        $tmp = tempnam(sys_get_temp_dir(), 'zst').'.xlsx';
        app(EmployeeImportService::class)->writeTemplate($tmp);
        $headers = Spreadsheet::read(new UploadedFile($tmp, 'template.xlsx', null, null, true), 5)[0];
        $this->assertContains('TS Number *', $headers);
        $this->assertContains('NHIMA No *', $headers);
        $this->assertContains('Teaching Subject *', $headers);
        $this->assertNotContains('Ignored Column', $headers);
        @unlink($tmp);

        // HR cannot unlock or modify the locked template.
        $this->actingAs($this->hr)
            ->post(route('settings.onboarding.unlock-template'))
            ->assertForbidden();

        $this->actingAs($this->hr)
            ->post(route('settings.onboarding.preset'), ['preset' => 'minimal'])
            ->assertSessionHasErrors('template');

        // Employer Admin CAN unlock it.
        $this->actingAs($this->admin)
            ->post(route('settings.onboarding.unlock-template'))
            ->assertRedirect();

        $this->assertNull($this->company->fresh()->template_locked_at);
    }

    public function test_analyze_large_csv_with_title_banner_row_succeeds_without_row_limit_error(): void
    {
        $lines = ['Ministry of Education - Staff List 2026'];
        $lines[] = 'First Name,Last Name,TS Number,TPIN,NRC,Teaching Subject';
        for ($i = 1; $i <= 250; $i++) {
            $subject = $i === 2 ? 'Chemistry' : '';
            $lines[] = "Teacher{$i},Banda,TS-{$i},1000000{$i},111{$i}/10/1,{$subject}";
        }

        $file = UploadedFile::fake()->createWithContent('large_teachers.csv', implode("\n", $lines));

        $this->actingAs($this->admin)
            ->post(route('settings.onboarding.analyze-template'), ['template_file' => $file])
            ->assertOk()
            ->assertSee('Teaching Subject')
            ->assertSee('Basic salary')
            ->assertSee('Add NAPSA SSN')
            ->assertSee('Add NHIMA No');
    }

    public function test_bulk_import_review_renders_cleanly_with_custom_template_missing_default_columns(): void
    {
        // Build a minimal template without job_title or payment_method.
        $this->actingAs($this->admin)
            ->post(route('settings.onboarding.build-template'), [
                'matched' => [
                    'first_name' => ['enabled' => '1', 'required' => '1', 'label' => 'First name'],
                    'last_name' => ['enabled' => '1', 'required' => '1', 'label' => 'Last name'],
                    'basic_salary' => ['enabled' => '1', 'required' => '1', 'label' => 'Basic salary'],
                    'staff_no' => ['enabled' => '1', 'required' => '1', 'label' => 'TS Number'],
                ],
                'custom' => [
                    ['include' => '1', 'key' => 'school_code', 'label' => 'School Code', 'example' => 'SC-01'],
                ],
            ])
            ->assertRedirect();

        $csv = "First name,Last name,TS Number,Basic salary,School Code\nChileshe,Banda,TS-1,8500,SC-01\n";
        $file = UploadedFile::fake()->createWithContent('import.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post(route('employees.import.store'), ['file' => $file]);
        $response->assertRedirect();

        $this->actingAs($this->admin)
            ->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('TS Number')
            ->assertSee('School Code');
    }
}
