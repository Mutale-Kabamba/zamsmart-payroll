<?php

namespace Tests\Feature;

use App\Jobs\SendEmployeePortalLoginJob;
use App\Models\Employee;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 1: bulk employee import (template, auto-mapping, row checks, commit). */
class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
    }

    private function csv(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('staff.csv', $contents);
    }

    private function uploadAndGetToken(string $contents): string
    {
        $response = $this->actingAs($this->hr)->post(route('employees.import.store'), ['file' => $this->csv($contents)]);
        $response->assertRedirect()->assertSessionHasNoErrors();
        preg_match('#/employees/import/([A-Za-z0-9]{32})#', $response->headers->get('Location'), $m);
        $this->assertNotEmpty($m[1] ?? null, 'Expected a redirect to the review page');

        return $m[1];
    }

    public function test_template_downloads_as_excel(): void
    {
        $this->actingAs($this->hr)->get(route('employees.import.create'))->assertOk()->assertSee('Download Excel template');
        $response = $this->actingAs($this->hr)->get(route('employees.import.template'));
        $response->assertOk();
        $this->assertStringContainsString('ZamSmart_Employee_Import_Template.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_upload_matches_columns_flags_bad_rows_and_imports_only_valid_ones(): void
    {
        Queue::fake();
        $before = Employee::withoutGlobalScopes()->count();

        $token = $this->uploadAndGetToken(implode("\n", [
            'Surname,First Name,NRC No,TPIN,Basic Pay,Date Joined,Email,Position,Contract',
            'Banda,Chileshe,123456/10/1,1001234567,"8,500",15/01/2026,chileshe@example.com,Clerk,permanent',
            'Phiri,Mutinta,999,1001234568,7000,2026-02-01,,Driver,fixed term',          // bad NRC
            'Zulu,Bupe,654321/11/1,12345,6000,2026-02-01,,Cleaner,casual',              // bad TPIN
            'Tembo,Mwila,111222/33/1,1001234569,abc,2026-02-01,,Guard,permanent',        // bad salary
            'Lungu,Natasha,222333/44/1,1001234570,9000,,natasha@example.com,Analyst,contract',
        ]));

        $review = $this->actingAs($this->hr)->get(route('employees.import.review', $token));
        $review->assertOk()
            ->assertSee('Check your import')
            ->assertSee('should look like 123456/10/1')
            ->assertSee('should be 10 digits')
            ->assertSee('is not a number')
            ->assertSee("No hire date", false)
            ->assertSee('Import 2 employees');

        $this->actingAs($this->hr)->post(route('employees.import.commit', $token), ['create_portal_logins' => 1])
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $this->assertSame($before + 2, Employee::withoutGlobalScopes()->count());

        Tenant::set($this->hr->company);
        $chileshe = Employee::where('nrc_number', '123456/10/1')->with('activeContract')->firstOrFail();
        $this->assertSame('Banda', $chileshe->last_name);
        $this->assertSame('2026-01-15', $chileshe->hire_date->toDateString());
        $this->assertEquals(8500.0, (float) $chileshe->activeContract->basic_salary);
        $this->assertMatchesRegularExpression('/^EMP-\d{3}$/', $chileshe->staff_no);
        $this->assertSame($this->hr->company_profile_id, $chileshe->company_profile_id);

        $natasha = Employee::where('nrc_number', '222333/44/1')->with('activeContract')->firstOrFail();
        $this->assertSame('fixed_term', $natasha->activeContract->contract_type);
        $this->assertNotSame($chileshe->staff_no, $natasha->staff_no);

        // Portal logins created without a usable password; details are generated and emailed by the job.
        $this->assertNotNull($chileshe->user_id);
        Queue::assertPushed(SendEmployeePortalLoginJob::class, 2);

        // The draft is removed after import.
        $this->actingAs($this->hr)->get(route('employees.import.review', $token))->assertRedirect(route('employees.import.create'));
    }

    public function test_duplicates_against_existing_staff_and_within_the_file_are_rejected(): void
    {
        Tenant::set($this->hr->company);
        $existing = Employee::firstOrFail();
        $existing->update(['nrc_number' => '555555/55/1']);
        Tenant::forget();

        $token = $this->uploadAndGetToken(implode("\n", [
            'Staff No,First name,Last name,NRC,Basic salary',
            "{$existing->staff_no},Ada,One,100000/10/1,5000",
            'NEW-1,Ben,Two,555555/55/1,5000',
            'NEW-2,Cara,Three,200000/10/1,5000',
            'NEW-2,Dan,Four,300000/10/1,5000',
        ]));

        $this->actingAs($this->hr)->get(route('employees.import.review', $token))
            ->assertSee("Staff No {$existing->staff_no} already exists.")
            ->assertSee('NRC 555555/55/1 already belongs to an employee.')
            ->assertSee('Staff No NEW-2 is repeated in this file')
            ->assertSee('Import 1 employee');
    }

    public function test_missing_required_column_blocks_import_until_matched(): void
    {
        $token = $this->uploadAndGetToken("Employee Name,Pay\nJane Mwale,4000\n");

        $this->actingAs($this->hr)->get(route('employees.import.review', $token))
            ->assertSee('Match these required columns')
            ->assertSee('Basic salary');

        $this->actingAs($this->hr)->post(route('employees.import.commit', $token))->assertSessionHasErrors('import');

        // Map "Pay" to basic salary; "Employee Name" was recognised as a full name.
        $this->actingAs($this->hr)->post(route('employees.import.mapping', $token), ['mapping' => [0 => 'full_name', 1 => 'basic_salary']])->assertRedirect();
        $this->actingAs($this->hr)->get(route('employees.import.review', $token))->assertSee('Import 1 employee');

        $this->actingAs($this->hr)->post(route('employees.import.commit', $token))->assertRedirect(route('employees.index'));
        Tenant::set($this->hr->company);
        $this->assertTrue(Employee::where('first_name', 'Jane')->where('last_name', 'Mwale')->exists());
    }

    public function test_employees_cannot_import_and_drafts_are_private_to_the_employer(): void
    {
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($employee)->get(route('employees.import.create'))->assertForbidden();

        $token = $this->uploadAndGetToken("First name,Last name,Basic salary\nA,B,1000\n");
        Storage::disk('local')->assertExists('companies/'.$this->hr->company_profile_id."/imports/{$token}.json");
    }

    public function test_the_excel_template_round_trips_with_identifiers_intact(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        app(\App\Services\EmployeeImportService::class)->writeTemplate($path);
        $file = new UploadedFile($path, 'template.xlsx', null, null, true);

        $response = $this->actingAs($this->hr)->post(route('employees.import.store'), ['file' => $file]);
        $response->assertSessionHasNoErrors();
        preg_match('#/employees/import/([A-Za-z0-9]{32})#', $response->headers->get('Location'), $m);

        $this->actingAs($this->hr)->get(route('employees.import.review', $m[1]))
            ->assertSee('Import 1 employee')
            ->assertSee('123456/10/1')
            ->assertSee('1001234567');
        @unlink($path);
    }
}
