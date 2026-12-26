<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\ErpConnector;
use App\Models\User;
use App\Services\ErpConnectorService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ErpConnectorTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $employerAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $company = CompanyProfile::create([
            'name' => 'Test Employer',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $this->employerAdmin = User::create([
            'name' => 'Employer Admin',
            'email' => 'employer@erp.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $company->id,
        ]);
        $this->employerAdmin->forceFill(['email_verified_at' => now()])->save();

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@erp.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $this->superAdmin->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_employer_admin_cannot_access_erp_connectors(): void
    {
        $this->actingAs($this->employerAdmin)
            ->get(route('platform.erp.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_configure_export_and_test_erp_connector(): void
    {
        Http::fake(['https://erp.example.com/*' => Http::response(['ok' => true], 200)]);

        $this->actingAs($this->superAdmin)
            ->post(route('platform.erp.store'), [
                'name' => 'Sage Pastel ZA',
                'provider' => 'sage_pastel',
                'webhook_url' => 'https://erp.example.com/hook',
                'webhook_secret' => 'super-secret-key',
                'split_by_department' => '1',
            ])
            ->assertRedirect();

        $connector = ErpConnector::first();
        $this->assertNotNull($connector);
        $this->assertEquals('super-secret-key', $connector->webhook_secret);
        $this->assertTrue($connector->split_by_department);

        // Verify balanced journal (Dr == Cr)
        $journal = app(ErpConnectorService::class)->sampleJournal($connector);
        $this->assertTrue($journal['balanced']);
        $this->assertEquals($journal['total_debits'], $journal['total_credits']);

        // Page renders cleanly
        $this->actingAs($this->superAdmin)
            ->get(route('platform.erp.index', ['connector' => $connector->id]))
            ->assertOk()
            ->assertSee('Balanced (Dr = Cr)', false);

        // Exports work for CSV, XML (Tally), and JSON
        $this->actingAs($this->superAdmin)->get(route('platform.erp.export', [$connector, 'csv']))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('platform.erp.export', [$connector, 'xml']))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('platform.erp.export', [$connector, 'json']))->assertOk();

        // Signed webhook test sends X-ZamSmart-Signature header and logs success
        $this->actingAs($this->superAdmin)
            ->post(route('platform.erp.test-webhook', $connector))
            ->assertRedirect();

        Http::assertSent(fn ($req) => $req->hasHeader('X-ZamSmart-Signature') && $req->header('X-ZamSmart-Event')[0] === 'payroll.journal.test');
        $this->assertDatabaseHas('erp_journal_logs', [
            'erp_connector_id' => $connector->id,
            'action' => 'webhook_test',
            'status' => 'success',
            'response_code' => 200,
        ]);

        // Delete works
        $this->actingAs($this->superAdmin)
            ->delete(route('platform.erp.destroy', $connector))
            ->assertRedirect(route('platform.erp.index'));
        $this->assertDatabaseCount('erp_connectors', 0);
    }
}
