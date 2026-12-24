<?php

namespace Database\Seeders;

use App\Models\CompanyProfile;
use App\Models\DocumentRequirement;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveRequest;
use App\Models\PayComponent;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@zamsmart.co.zm'],
            [
                'name' => 'HR & Payroll Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        CompanyProfile::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'ZamSmart SME Limited',
                'tpin' => '1002345678',
                'napsa_employer_no' => 'NAP-ZM-004821',
                'nhima_employer_no' => 'NHI-ZM-009142',
                'wcfcb_rate' => 0.0150,
                'sdl_applicable' => false,
                'pay_day' => 28,
                'address' => 'Plot 1420 Cairo Road, Lusaka, Zambia',
                'email' => 'payroll@zamsmart.co.zm',
                'phone' => '+260 211 223344',
                'bank_name' => 'Zanaco Bank',
                'bank_account_no' => '0123456789012',
            ]
        );

        foreach (PayComponent::defaultCatalog() as $component) {
            PayComponent::updateOrCreate(['code' => $component['code']], $component);
        }

        foreach (DocumentRequirement::defaultCatalog() as $req) {
            DocumentRequirement::updateOrCreate(['code' => $req['code']], $req);
        }

        StatutoryRuleVersion::updateOrCreate(
            ['name' => 'Zambia Statutory Rules 2025/2026'],
            [
                'effective_from' => '2025-01-01',
                'effective_to' => null,
                'paye_bands' => [
                    ['min' => 0, 'max' => 5100, 'rate' => 0.00],
                    ['min' => 5100, 'max' => 7100, 'rate' => 0.20],
                    ['min' => 7100, 'max' => 9200, 'rate' => 0.30],
                    ['min' => 9200, 'max' => null, 'rate' => 0.37],
                ],
                'napsa_employee_rate' => 0.0500,
                'napsa_employer_rate' => 0.0500,
                'napsa_insurable_ceiling' => 37236.00,
                'napsa_max_employee_contribution' => 1861.80,
                'napsa_base' => 'gross',
                'nhima_employee_rate' => 0.0100,
                'nhima_employer_rate' => 0.0100,
                'nhima_base' => 'basic',
                'sdl_rate' => 0.0050,
                'overtime_normal_multiplier' => 1.50,
                'overtime_holiday_multiplier' => 2.00,
                'standard_monthly_hours' => 195.00,
                'annual_leave_days_per_month' => 2.00,
                'minimum_wages' => [
                    'domestic' => 1300.00,
                    'general' => 2313.00,
                    'shop' => 2500.00,
                    'skilled' => 3500.00,
                    'management' => 5000.00,
                ],
                'is_active' => true,
            ]
        );

        $empUser = User::updateOrCreate(
            ['email' => 'mwansa@zamsmart.co.zm'],
            [
                'name' => 'Mwansa Banda',
                'password' => Hash::make('password'),
                'role' => 'employee',
            ]
        );

        $employeesData = [
            [
                'user_id' => $empUser->id,
                'staff_no' => 'EMP-001',
                'first_name' => 'Mwansa',
                'last_name' => 'Banda',
                'nrc_number' => '234561/10/1',
                'tpin' => '1009876541',
                'napsa_ssn' => 'ZM-NAP-10001',
                'nhima_number' => 'NHI-10001',
                'email' => 'mwansa@zamsmart.co.zm',
                'whatsapp_phone' => '260977111222',
                'job_title' => 'Operations Manager',
                'department' => 'Operations',
                'job_category' => 'management',
                'bank_name' => 'Zanaco Bank',
                'bank_branch' => 'Cairo Road',
                'bank_account_no' => '001122334455',
                'payment_method' => 'bank',
                'hire_date' => '2024-02-01',
                'annual_leave_balance' => 14.0,
                'contract' => [
                    'contract_type' => 'fixed_term',
                    'basic_salary' => 32000.00,
                    'housing_allowance' => 6000.00,
                    'transport_allowance' => 2500.00,
                    'other_taxable_allowances' => 0,
                    'non_taxable_allowances' => 0,
                    'gratuity_rate' => 0.2500,
                    'recurring_deductions' => [
                        ['name' => 'Staff Savings Co-op', 'amount' => 1500.00, 'consent_signed' => true],
                    ],
                    'start_date' => '2024-02-01',
                    'end_date' => '2027-01-15',
                ],
            ],
            [
                'user_id' => null,
                'staff_no' => 'EMP-002',
                'first_name' => 'Chileshe',
                'last_name' => 'Mutale',
                'nrc_number' => '312890/10/1',
                'tpin' => '1009876542',
                'napsa_ssn' => 'ZM-NAP-10002',
                'nhima_number' => 'NHI-10002',
                'email' => 'chileshe@zamsmart.co.zm',
                'whatsapp_phone' => '260966222333',
                'job_title' => 'Accountant',
                'department' => 'Finance',
                'job_category' => 'skilled',
                'bank_name' => 'Stanbic Bank',
                'bank_branch' => 'Lusaka Main',
                'bank_account_no' => '913000112233',
                'payment_method' => 'bank',
                'hire_date' => '2023-06-15',
                'annual_leave_balance' => 18.0,
                'contract' => [
                    'contract_type' => 'permanent',
                    'basic_salary' => 14500.00,
                    'housing_allowance' => 2500.00,
                    'transport_allowance' => 1200.00,
                    'other_taxable_allowances' => 500.00,
                    'non_taxable_allowances' => 0,
                    'gratuity_rate' => 0,
                    'recurring_deductions' => [
                        ['name' => 'Salary Advance Recovery', 'amount' => 1000.00, 'consent_signed' => true],
                    ],
                    'start_date' => '2023-06-15',
                    'end_date' => null,
                ],
            ],
            [
                'user_id' => null,
                'staff_no' => 'EMP-003',
                'first_name' => 'Thandiwe',
                'last_name' => 'Phiri',
                'nrc_number' => '412009/10/1',
                'tpin' => '1009876543',
                'napsa_ssn' => 'ZM-NAP-10003',
                'nhima_number' => 'NHI-10003',
                'email' => 'thandiwe@zamsmart.co.zm',
                'whatsapp_phone' => '260955333444',
                'job_title' => 'Sales Associate',
                'department' => 'Sales',
                'job_category' => 'shop',
                'bank_name' => 'Airtel Money',
                'bank_branch' => 'Mobile',
                'bank_account_no' => '0977333444',
                'payment_method' => 'mobile_money',
                'hire_date' => '2025-01-10',
                'annual_leave_balance' => 8.0,
                'contract' => [
                    'contract_type' => 'permanent',
                    'basic_salary' => 6500.00,
                    'housing_allowance' => 1000.00,
                    'transport_allowance' => 600.00,
                    'other_taxable_allowances' => 0,
                    'non_taxable_allowances' => 0,
                    'gratuity_rate' => 0,
                    'recurring_deductions' => [],
                    'start_date' => '2025-01-10',
                    'end_date' => null,
                ],
            ],
            [
                'user_id' => null,
                'staff_no' => 'EMP-004',
                'first_name' => 'Lombe',
                'last_name' => 'Zulu',
                'nrc_number' => '519822/10/1',
                'tpin' => '1009876544',
                'napsa_ssn' => 'ZM-NAP-10004',
                'nhima_number' => 'NHI-10004',
                'email' => 'lombe@zamsmart.co.zm',
                'whatsapp_phone' => '260977444555',
                'job_title' => 'Office Assistant',
                'department' => 'Admin',
                'job_category' => 'general',
                'bank_name' => 'FNB Zambia',
                'bank_branch' => 'Manda Hill',
                'bank_account_no' => '620044556677',
                'payment_method' => 'bank',
                'hire_date' => '2025-04-01',
                'annual_leave_balance' => 6.0,
                'contract' => [
                    'contract_type' => 'permanent',
                    'basic_salary' => 4200.00,
                    'housing_allowance' => 500.00,
                    'transport_allowance' => 400.00,
                    'other_taxable_allowances' => 0,
                    'non_taxable_allowances' => 0,
                    'gratuity_rate' => 0,
                    'recurring_deductions' => [],
                    'start_date' => '2025-04-01',
                    'end_date' => null,
                ],
            ],
        ];

        foreach ($employeesData as $data) {
            $contractData = $data['contract'];
            unset($data['contract']);

            $employee = Employee::updateOrCreate(
                ['staff_no' => $data['staff_no']],
                $data
            );

            EmployeeContract::updateOrCreate(
                ['employee_id' => $employee->id, 'is_active' => true],
                array_merge($contractData, ['is_active' => true])
            );
        }

        $firstEmployee = Employee::where('staff_no', 'EMP-001')->first();
        if ($firstEmployee && LeaveRequest::count() === 0) {
            LeaveRequest::create([
                'employee_id' => $firstEmployee->id,
                'leave_type' => 'annual',
                'start_date' => '2026-12-28',
                'end_date' => '2026-12-30',
                'days' => 3,
                'is_paid' => true,
                'reason' => 'Year-end family break',
                'status' => 'pending',
            ]);
        }
    }
}
