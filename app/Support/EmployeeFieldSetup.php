<?php

namespace App\Support;

use App\Models\CompanyProfile;
use App\Services\EmployeeImportService;
use Illuminate\Support\Str;

/**
 * Manages each employer's custom employee information fields (standard toggles,
 * required flags, custom labels, and industry-specific custom fields).
 */
class EmployeeFieldSetup
{
    /** Core fields that cannot be disabled because payroll cannot run without them. */
    public const LOCKED_FIELDS = ['first_name', 'last_name', 'basic_salary'];

    /** Logical groupings for the setup UI. */
    public const GROUPS = [
        'Basic & Mandatory' => ['first_name', 'last_name', 'staff_no', 'basic_salary'],
        'Statutory & IDs' => ['nrc_number', 'tpin', 'napsa_ssn', 'nhima_number'],
        'Contact & Role' => ['email', 'whatsapp_phone', 'job_title', 'department', 'job_category', 'hire_date'],
        'Payment & Contract' => ['payment_method', 'bank_name', 'bank_branch', 'bank_account_no', 'contract_type', 'housing_allowance', 'transport_allowance', 'contract_end_date', 'gratuity_percent'],
    ];

    /** Starting presets by industry. */
    public static function presets(): array
    {
        return [
            'standard' => [
                'label' => 'Standard Zambian Business',
                'hint' => 'Full statutory IDs, bank details, allowances, and contract fields.',
                'enabled' => array_keys(EmployeeImportService::FIELDS),
                'required' => ['first_name', 'last_name', 'basic_salary', 'nrc_number'],
                'labels' => [],
                'custom' => [],
            ],
            'government_school' => [
                'label' => 'Government / School (Teachers)',
                'hint' => 'Focused on Employee / TS Number, TPIN, NRC, NAPSA, Station/School, and Grade.',
                'enabled' => ['first_name', 'last_name', 'staff_no', 'tpin', 'nrc_number', 'napsa_ssn', 'nhima_number', 'whatsapp_phone', 'job_title', 'department', 'hire_date', 'payment_method', 'bank_name', 'bank_account_no', 'basic_salary'],
                'required' => ['first_name', 'last_name', 'staff_no', 'tpin', 'nrc_number', 'basic_salary'],
                'labels' => ['staff_no' => 'Employee / TS Number', 'department' => 'School / Station'],
                'custom' => [
                    ['key' => 'teaching_subject', 'label' => 'Teaching Subject / Specialty', 'required' => false, 'example' => 'Mathematics'],
                    ['key' => 'salary_scale', 'label' => 'Salary Scale / Grade', 'required' => false, 'example' => 'J10'],
                ],
            ],
            'ngo' => [
                'label' => 'NGO / Donor-Funded',
                'hint' => 'Includes fixed-term end dates, gratuity %, and project/department tags.',
                'enabled' => ['first_name', 'last_name', 'staff_no', 'nrc_number', 'tpin', 'napsa_ssn', 'nhima_number', 'email', 'whatsapp_phone', 'job_title', 'department', 'hire_date', 'payment_method', 'bank_name', 'bank_account_no', 'contract_type', 'basic_salary', 'housing_allowance', 'transport_allowance', 'contract_end_date', 'gratuity_percent'],
                'required' => ['first_name', 'last_name', 'nrc_number', 'tpin', 'napsa_ssn', 'email', 'basic_salary'],
                'labels' => ['department' => 'Project / Grant'],
                'custom' => [],
            ],
            'minimal' => [
                'label' => 'Minimal / Small Team',
                'hint' => 'Only the essentials to get started quickly.',
                'enabled' => ['first_name', 'last_name', 'staff_no', 'nrc_number', 'whatsapp_phone', 'job_title', 'payment_method', 'bank_name', 'bank_account_no', 'basic_salary'],
                'required' => ['first_name', 'last_name', 'basic_salary'],
                'labels' => [],
                'custom' => [],
            ],
        ];
    }

    /**
     * Full ordered list of all standard fields with the employer's effective settings.
     *
     * @return array<string, array{key: string, label: string, default_label: string, enabled: bool, required: bool, locked: bool, example: string, is_custom: bool}>
     */
    public static function allFields(?CompanyProfile $company = null): array
    {
        $company ??= Tenant::company();
        $saved = is_array($company?->employee_fields_config) ? $company->employee_fields_config : [];
        $hasCustomConfig = ! empty($saved);

        $out = [];
        foreach (EmployeeImportService::FIELDS as $key => $meta) {
            $locked = in_array($key, self::LOCKED_FIELDS, true);
            $cfg = $saved[$key] ?? null;

            $enabled = $locked ? true : ($hasCustomConfig ? (bool) ($cfg['enabled'] ?? false) : true);
            $required = $locked ? true : (bool) ($cfg['required'] ?? (! empty($meta['required'])));
            $label = trim((string) ($cfg['label'] ?? '')) ?: $meta['label'];

            $out[$key] = [
                'key' => $key,
                'label' => $label,
                'default_label' => $meta['label'],
                'enabled' => $enabled,
                'required' => $enabled && $required,
                'locked' => $locked,
                'example' => $meta['example'] ?? '',
                'is_custom' => false,
            ];
        }

        return $out;
    }

    /**
     * Custom industry fields defined by the employer.
     *
     * @return array<int, array{key: string, label: string, required: bool, example: string, is_custom: bool}>
     */
    public static function customFields(?CompanyProfile $company = null): array
    {
        $company ??= Tenant::company();
        $raw = is_array($company?->custom_employee_fields) ? $company->custom_employee_fields : [];

        return collect($raw)->map(function ($f) {
            $label = trim((string) ($f['label'] ?? ''));
            $key = trim((string) ($f['key'] ?? '')) ?: Str::slug($label, '_');

            return [
                'key' => $key,
                'label' => $label,
                'required' => (bool) ($f['required'] ?? false),
                'example' => trim((string) ($f['example'] ?? '')),
                'is_custom' => true,
            ];
        })->filter(fn ($f) => $f['label'] !== '' && $f['key'] !== '')->values()->all();
    }

    /**
     * Ordered fields that belong in THIS employer's Excel template (enabled standard + custom).
     *
     * @return array<string, array{key: string, label: string, required: bool, example: string, is_custom: bool}>
     */
    public static function templateFields(?CompanyProfile $company = null): array
    {
        $fields = [];
        foreach (self::allFields($company) as $key => $field) {
            if ($field['enabled']) {
                $fields[$key] = $field;
            }
        }

        foreach (self::customFields($company) as $cf) {
            $fields['custom:'.$cf['key']] = $cf;
        }

        return $fields;
    }
}
