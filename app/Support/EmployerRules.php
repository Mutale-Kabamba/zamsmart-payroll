<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * Validation rules shared by employer sign-up, re-application and Super Admin registration.
 */
class EmployerRules
{
    public static function company(): array
    {
        return [
            'company.name' => ['required', 'string', 'max:150'],
            'company.tpin' => ['required', 'digits:10'],
            'company.pacra_number' => ['required', 'string', 'max:60'],
            'company.napsa_employer_no' => ['required', 'string', 'max:50'],
            'company.nhima_employer_no' => ['required', 'string', 'max:50'],
            'company.address' => ['required', 'string', 'max:255'],
            'company.town' => ['nullable', 'string', \Illuminate\Validation\Rule::in(ZambiaPlaces::towns())],
            'company.phone' => ['required', 'string', 'max:40'],
            'company.email' => ['required', 'email', 'max:150'],
        ];
    }

    public static function admin(bool $withPassword = true): array
    {
        return array_filter([
            'admin.name' => ['required', 'string', 'max:120'],
            'admin.email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'admin.password' => $withPassword ? ['required', 'confirmed', Password::min(8)->letters()->numbers()] : null,
        ]);
    }

    public static function documents(bool $required = true): array
    {
        $rule = [$required ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        return [
            'documents.pacra_certificate' => $rule,
            'documents.tpin_certificate' => $rule,
            'documents.napsa_certificate' => $rule,
            'documents.nhima_certificate' => $rule,
        ];
    }

    public static function attributes(): array
    {
        return [
            'company.name' => 'company name',
            'company.tpin' => 'company TPIN',
            'company.pacra_number' => 'PACRA registration number',
            'company.napsa_employer_no' => 'NAPSA employer number',
            'company.nhima_employer_no' => 'NHIMA employer number',
            'company.address' => 'physical address',
            'company.town' => 'town / district',
            'company.phone' => 'phone number',
            'company.email' => 'company email',
            'admin.name' => 'your name',
            'admin.email' => 'your email',
            'admin.password' => 'password',
            'documents.pacra_certificate' => 'PACRA certificate',
            'documents.tpin_certificate' => 'ZRA TPIN certificate',
            'documents.napsa_certificate' => 'NAPSA employer certificate',
            'documents.nhima_certificate' => 'NHIMA employer certificate',
        ];
    }
}
