<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\User;
use App\Support\Tenant;
use App\Support\ZambiaInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZambiaInputValidationTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Validation Test Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@val.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_zambia_input_normalizes_and_validates_all_formats_including_new_prefixes(): void
    {
        // NRC
        $this->assertSame('123456/10/1', ZambiaInput::normalizeNrc('123456101'));
        $this->assertSame('123456/10/2', ZambiaInput::normalizeNrc('123456-10-2'));
        $this->assertTrue(ZambiaInput::isValidNrc('123456/10/3'));
        $this->assertFalse(ZambiaInput::isValidNrc('123456/10/9'));
        $this->assertFalse(ZambiaInput::isValidNrc('12345'));

        // TPIN (strips spaces & Excel .0)
        $this->assertSame('1001234567', ZambiaInput::normalizeDigits('1001 234 567'));
        $this->assertSame('1001234567', ZambiaInput::normalizeDigits('1001234567.0'));
        $this->assertTrue(ZambiaInput::isValidTpin('1001234567'));
        $this->assertFalse(ZambiaInput::isValidTpin('12345'));

        // Mobile prefixes: Airtel (097/077/057), MTN (096/076/056), Zamtel (095/075/055)
        $this->assertSame('Airtel', ZambiaInput::detectZambiaNetwork('0571234567'));
        $this->assertSame('MTN', ZambiaInput::detectZambiaNetwork('0561234567'));
        $this->assertSame('Zamtel', ZambiaInput::detectZambiaNetwork('0551234567'));
        $this->assertSame('+260571234567', ZambiaInput::normalizePhone('0571234567'));
        $this->assertSame('+260561234567', ZambiaInput::normalizePhone('0561234567'));
        $this->assertSame('+260551234567', ZambiaInput::normalizePhone('0551234567'));
        $this->assertTrue(ZambiaInput::isValidPhone('0571234567'));
        $this->assertTrue(ZambiaInput::isValidPhone('0561234567'));
        $this->assertTrue(ZambiaInput::isValidPhone('0551234567'));
        $this->assertTrue(ZambiaInput::isValidPhone('+260971234567'));
        $this->assertFalse(ZambiaInput::isValidPhone('0911234567'));

        // International E.164 allowed
        $this->assertTrue(ZambiaInput::isValidPhone('+27821234567'));
        $this->assertTrue(ZambiaInput::isValidPhone('+447911123456'));
        $this->assertSame('+27821234567', ZambiaInput::normalizePhone('0027821234567'));

        // Email typo hints
        $this->assertSame('user@gmail.com', ZambiaInput::suggestEmailFix('user@gmial.com'));
        $this->assertNull(ZambiaInput::suggestEmailFix('user@gmail.com'));
    }

    public function test_employee_controller_blocks_invalid_formats_and_active_duplicates(): void
    {
        Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-001',
            'first_name' => 'Existing',
            'last_name' => 'Staff',
            'nrc_number' => '111111/10/1',
            'tpin' => '1000000001',
            'napsa_ssn' => '998877665',
            'job_title' => 'Officer',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        // Invalid NRC, TPIN, and phone are blocked
        $this->actingAs($this->admin)
            ->post(route('employees.store'), [
                'staff_no' => 'EMP-002',
                'first_name' => 'Bad',
                'last_name' => 'Input',
                'nrc_number' => '111111/10/9',
                'tpin' => '12345',
                'whatsapp_phone' => '0911234567',
                'job_title' => 'Clerk',
                'job_category' => 'general',
                'payment_method' => 'cash',
                'hire_date' => '2026-01-01',
                'status' => 'active',
                'contract_type' => 'permanent',
                'basic_salary' => 5000,
                'start_date' => '2026-01-01',
            ])
            ->assertSessionHasErrors(['nrc_number', 'tpin', 'whatsapp_phone']);

        // Duplicate NRC, TPIN, and SSN for active employees in same company are blocked
        $this->actingAs($this->admin)
            ->post(route('employees.store'), [
                'staff_no' => 'EMP-003',
                'first_name' => 'Dup',
                'last_name' => 'Staff',
                'nrc_number' => '111111101', // normalizes to 111111/10/1
                'tpin' => '1000000001',
                'napsa_ssn' => '998877665',
                'whatsapp_phone' => '0571234567', // valid Airtel 057
                'job_title' => 'Clerk',
                'job_category' => 'general',
                'payment_method' => 'cash',
                'hire_date' => '2026-01-01',
                'status' => 'active',
                'contract_type' => 'permanent',
                'basic_salary' => 5000,
                'start_date' => '2026-01-01',
            ])
            ->assertSessionHasErrors(['nrc_number', 'tpin', 'napsa_ssn']);
    }
}
