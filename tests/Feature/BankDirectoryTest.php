<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\ZambiaBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ZambiaBankSeeder::class);

        $company = CompanyProfile::create([
            'name' => 'Bank Test Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'bank@test.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_seeder_loads_exact_17_boz_institutions_with_branches(): void
    {
        $this->assertSame(17, Bank::count());
        $this->assertGreaterThan(350, BankBranch::count());
        $this->assertTrue(Bank::where('short_name', 'ZNBS')->exists());
        $this->assertTrue(Bank::where('short_name', 'Natsave')->exists());
        $this->assertFalse(Bank::where('short_name', 'Bayport')->exists());
    }

    public function test_canonical_bank_name_matching_normalizes_messy_excel_values(): void
    {
        $this->assertSame('Zanaco', Bank::canonicalName('ZANACO PLC'));
        $this->assertSame('FNB', Bank::canonicalName('First National Bank Zambia'));
        $this->assertSame('ABSA', Bank::canonicalName('absa bank zambia'));
        $this->assertSame('Stanchart', Bank::canonicalName('Standard Chartered'));
        $this->assertSame('Indo-Zambia', Bank::canonicalName('Indo Zambia Bank'));
        $this->assertSame('ZNBS', Bank::canonicalName('Zambia National Building Society'));
    }

    public function test_branch_lookup_endpoint_filters_by_bank_and_town_without_overcrowding(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('lookup.banks'))
            ->assertOk()
            ->assertJsonCount(17);

        $res = $this->actingAs($this->admin)
            ->getJson(route('lookup.banks.branches', ['bank' => 'Zanaco', 'q' => 'Kitwe']))
            ->assertOk();

        $names = collect($res->json())->pluck('name')->all();
        $this->assertContains('Kitwe Business Centre', $names);
        $this->assertContains('Mukuba Mall Branch', $names);
        $this->assertNotContains('Acacia Park', $names);

        // meta=1 returns Bank Code, SWIFT/BIC & branch sort codes for dynamic auto-fill
        $meta = $this->actingAs($this->admin)
            ->getJson(route('lookup.banks.branches', ['bank' => 'Zanaco', 'q' => 'Manda Hill', 'meta' => 1]))
            ->assertOk()
            ->json();

        $this->assertSame('01', $meta['bank']['bank_code']);
        $this->assertSame('ZNCOZMLU', $meta['bank']['swift_code']);
        $this->assertSame('010078', $meta['branches'][0]['sort_code']);

        $natsave = $this->actingAs($this->admin)
            ->getJson(route('lookup.banks.branches', ['bank' => 'Natsave', 'meta' => 1]))
            ->assertOk()
            ->json();

        $this->assertSame('58', $natsave['bank']['bank_code']);
        $this->assertSame('NSCBZML1', $natsave['bank']['swift_code']);
        $this->assertSame('030007', $natsave['bank']['default_sort_code']);

        // Embedded picker script renders cleanly with BOZ bank & SWIFT codes
        $pickerHtml = view('partials._bank-branch-picker')->render();
        $this->assertStringContainsString('ZNCOZMLU', $pickerHtml);
        $this->assertStringContainsString('BARCZMLX', $pickerHtml);
        $this->assertStringContainsString('030007', $pickerHtml);
    }
}
