<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\EmployeeImportService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeImportSmartFixerTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'FixCo Zambia',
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

    public function test_auto_fix_cleans_nrc_tpin_salary_email_names_and_contract_type(): void
    {
        $csv = "Staff No,First Name,Last Name,NRC,TPIN,Email,Basic Salary,Contract Type\n"
             ."EMP-001,CHILESHE,BANDA,123456101,100 123 4567,CHILESHE@GAMIL.COM,\"K 12,500/mo\",ftc\n"
             ."EMP-001,MWAMBA,PHIRI,654321-10-1,1009998887,mwamba@yaho.com,\"ZMW 8,000\",perm\n";

        $file = UploadedFile::fake()->createWithContent('messy.csv', $csv);
        $service = app(EmployeeImportService::class);
        $token = $service->upload($file);

        $this->actingAs($this->admin)
            ->post(route('employees.import.auto-fix', $token))
            ->assertRedirect(route('employees.import.review', $token));

        $draft = $service->draft($token);
        $report = $service->validate($draft);

        $this->assertSame(0, $report['invalid']);
        $this->assertSame(2, $report['valid']);

        $r0 = $report['rows'][0]['data'];
        $this->assertSame('Chileshe', $r0['first_name']);
        $this->assertSame('Banda', $r0['last_name']);
        $this->assertSame('123456/10/1', $r0['nrc_number']);
        $this->assertSame('1001234567', $r0['tpin']);
        $this->assertSame('chileshe@gmail.com', $r0['email']);
        $this->assertSame(12500.0, $r0['basic_salary']);
        $this->assertSame('fixed_term', $r0['contract_type']);

        $r1 = $report['rows'][1]['data'];
        $this->assertNotSame($r0['staff_no'], $r1['staff_no']); // Duplicate auto-reassigned!
        $this->assertSame('654321/10/1', $r1['nrc_number']);
        $this->assertSame('mwamba@yahoo.com', $r1['email']);
        $this->assertSame(8000.0, $r1['basic_salary']);
        $this->assertSame('permanent', $r1['contract_type']);
    }

    public function test_inline_row_edit_remove_and_errors_csv_download(): void
    {
        $csv = "First Name,Last Name,Basic Salary\n"
             ."Alice,Banda,not_a_number\n"
             ."Bob,Phiri,\n";

        $file = UploadedFile::fake()->createWithContent('bad.csv', $csv);
        $service = app(EmployeeImportService::class);
        $token = $service->upload($file);

        // Errors CSV downloads cleanly
        $this->actingAs($this->admin)
            ->get(route('employees.import.errors-csv', $token))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Inline edit fixes row 0
        $this->actingAs($this->admin)
            ->patch(route('employees.import.rows.update', [$token, 0]), [
                'values' => [0 => 'Alice', 1 => 'Banda', 2 => '9500'],
            ])
            ->assertRedirect(route('employees.import.review', $token));

        $report = $service->validate($service->draft($token));
        $this->assertSame(1, $report['valid']);
        $this->assertSame(1, $report['invalid']);

        // Remove row 1
        $this->actingAs($this->admin)
            ->delete(route('employees.import.rows.destroy', [$token, 1]))
            ->assertRedirect(route('employees.import.review', $token));

        $report = $service->validate($service->draft($token));
        $this->assertSame(1, $report['valid']);
        $this->assertSame(0, $report['invalid']);
    }
}
