<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class AccountingAccount extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    /** Default Zambian payroll Chart of Accounts mapping (Sage Pastel / Palladium / QuickBooks friendly). */
    public const DEFAULTS = [
        'bank' => ['code' => '1000', 'name' => 'Bank', 'category' => 'asset'],
        'employee_loans' => ['code' => '1300', 'name' => 'Employee Loans', 'category' => 'asset'],
        'salary_advances' => ['code' => '1301', 'name' => 'Salary Advances', 'category' => 'asset'],
        'net_salaries_payable' => ['code' => '2100', 'name' => 'Net Salaries Payable', 'category' => 'liability'],
        'paye_payable' => ['code' => '2200', 'name' => 'PAYE Payable', 'category' => 'liability'],
        'napsa_payable' => ['code' => '2201', 'name' => 'NAPSA Payable', 'category' => 'liability'],
        'nhima_payable' => ['code' => '2202', 'name' => 'NHIMA Payable', 'category' => 'liability'],
        'sdl_payable' => ['code' => '2203', 'name' => 'SDL Payable', 'category' => 'liability'],
        'wcfcb_payable' => ['code' => '2204', 'name' => 'WCFCB Payable', 'category' => 'liability'],
        'gratuity_liability' => ['code' => '2300', 'name' => 'Gratuity Liability', 'category' => 'liability'],
        'third_party_deductions' => ['code' => '2301', 'name' => 'Third Party Deductions Payable', 'category' => 'liability'],
        'leave_provision' => ['code' => '2310', 'name' => 'Leave Pay Provision', 'category' => 'liability'],
        'notice_recovery_income' => ['code' => '4100', 'name' => 'Notice Recovery Income', 'category' => 'income'],
        'salaries_expense' => ['code' => '5100', 'name' => 'Salaries and Wages', 'category' => 'expense'],
        'leave_expense' => ['code' => '5150', 'name' => 'Leave Pay Expense', 'category' => 'expense'],
        'termination_costs' => ['code' => '5160', 'name' => 'Termination Costs', 'category' => 'expense'],
        'employer_napsa_expense' => ['code' => '5200', 'name' => 'Employer NAPSA', 'category' => 'expense'],
        'employer_nhima_expense' => ['code' => '5201', 'name' => 'Employer NHIMA', 'category' => 'expense'],
        'employer_sdl_expense' => ['code' => '5202', 'name' => 'Employer SDL', 'category' => 'expense'],
        'employer_wcfcb_expense' => ['code' => '5203', 'name' => 'Employer WCFCB', 'category' => 'expense'],
        'gratuity_expense' => ['code' => '5300', 'name' => 'Gratuity Expense', 'category' => 'expense'],
        'rounding_differences' => ['code' => '9998', 'name' => 'Payroll Rounding Differences', 'category' => 'expense'],
        'payroll_suspense' => ['code' => '9999', 'name' => 'Payroll Suspense', 'category' => 'liability'],
    ];

    /** Seed missing default COA mappings for a company and return keyed array. */
    public static function mapFor(?int $companyId = null): array
    {
        $rows = $companyId
            ? static::withoutGlobalScopes()->where('company_profile_id', $companyId)->get()->keyBy('mapping_key')
            : static::all()->keyBy('mapping_key');

        $map = [];
        foreach (self::DEFAULTS as $key => $def) {
            $row = $rows->get($key);
            $map[$key] = [
                'code' => $row?->account_code ?: $def['code'],
                'name' => $row?->account_name ?: $def['name'],
                'category' => $row?->category ?: $def['category'],
            ];
        }

        return $map;
    }
}
