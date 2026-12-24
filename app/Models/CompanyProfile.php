<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'wcfcb_rate' => 'float',
            'sdl_applicable' => 'boolean',
            'pay_day' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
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
        ]);
    }
}
