<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Platform-level ERP / accounting connector template (Super Admin only for now).
 * Credentials/secrets are encrypted at rest via Laravel's encrypted cast.
 */
class ErpConnector extends Model
{
    public const PROVIDERS = [
        'sage_pastel' => 'Sage Pastel / Sage 50c (CSV)',
        'quickbooks' => 'QuickBooks Online / Desktop (CSV)',
        'xero' => 'Xero Manual Journal (CSV)',
        'tally' => 'Tally Prime (XML Voucher)',
        'webhook' => 'Generic REST Webhook (HMAC JSON)',
        'generic' => 'Generic Balanced Journal (CSV / JSON)',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'webhook_secret' => 'encrypted',
            'split_by_department' => 'boolean',
            'is_active' => 'boolean',
            'account_mappings' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ErpJournalLog::class)->latest();
    }

    public function providerLabel(): string
    {
        return self::PROVIDERS[$this->provider] ?? ucfirst($this->provider);
    }

    /**
     * Default Zambian Payroll Chart of Accounts template.
     *
     * @return array<string, array{code: string, name: string, type: string}>
     */
    public static function defaultZambianMappings(): array
    {
        return [
            // Debit — Expenses
            'basic_salaries' => ['code' => '6100', 'name' => 'Basic Salaries Expense', 'type' => 'debit'],
            'overtime_night' => ['code' => '6110', 'name' => 'Overtime & Night Shift Expense', 'type' => 'debit'],
            'allowances' => ['code' => '6120', 'name' => 'Housing, Transport & Allowances Expense', 'type' => 'debit'],
            'napsa_employer' => ['code' => '6200', 'name' => 'Employer NAPSA Contribution (5%)', 'type' => 'debit'],
            'nhima_employer' => ['code' => '6210', 'name' => 'Employer NHIMA Contribution (1%)', 'type' => 'debit'],
            'sdl_employer' => ['code' => '6220', 'name' => 'Skills Development Levy (0.5%)', 'type' => 'debit'],
            'wcfcb_employer' => ['code' => '6230', 'name' => 'WCFCB Employer Contribution', 'type' => 'debit'],
            'gratuity_expense' => ['code' => '6240', 'name' => 'Gratuity Accrual Expense', 'type' => 'debit'],
            // Credit — Liabilities / Clearing
            'net_pay_payable' => ['code' => '2100', 'name' => 'Net Salaries Payable', 'type' => 'credit'],
            'paye_payable' => ['code' => '2110', 'name' => 'ZRA PAYE Payable', 'type' => 'credit'],
            'napsa_payable' => ['code' => '2120', 'name' => 'NAPSA Payable (Emp + Er)', 'type' => 'credit'],
            'nhima_payable' => ['code' => '2130', 'name' => 'NHIMA Payable (Emp + Er)', 'type' => 'credit'],
            'sdl_payable' => ['code' => '2140', 'name' => 'ZRA SDL Payable', 'type' => 'credit'],
            'wcfcb_payable' => ['code' => '2150', 'name' => 'WCFCB Payable', 'type' => 'credit'],
            'gratuity_provision' => ['code' => '2160', 'name' => 'Gratuity Provision', 'type' => 'credit'],
            'voluntary_deductions' => ['code' => '2170', 'name' => 'Loans & Voluntary Deductions Clearing', 'type' => 'credit'],
        ];
    }
}
