<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bank extends Model
{
    public const CATEGORY_LABELS = [
        'commercial_bank' => 'Commercial Banks',
        'building_society' => 'Building Society & Savings Bank',
        'savings_bank' => 'Building Society & Savings Bank',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(BankBranch::class)->orderBy('town')->orderBy('name');
    }

    /** Match messy user/Excel bank names (e.g. "ZANACO PLC", "fnb zambia") to a canonical short_name. */
    public static function canonicalName(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $clean = strtolower(trim(preg_replace('/\s+/', ' ', $raw) ?? $raw));
        if ($clean === '') {
            return null;
        }

        $aliases = [
            'ab bank' => 'AB Bank',
            'ab bank zambia' => 'AB Bank',
            'absa' => 'ABSA',
            'absa bank' => 'ABSA',
            'absa bank zambia' => 'ABSA',
            'barclays' => 'ABSA',
            'access' => 'Access',
            'access bank' => 'Access',
            'atlas mara' => 'Access',
            'boc' => 'BOC',
            'bank of china' => 'BOC',
            'citibank' => 'Citibank',
            'citi' => 'Citibank',
            'ecobank' => 'Ecobank',
            'eco bank' => 'Ecobank',
            'fab' => 'FAB',
            'first alliance' => 'FAB',
            'first alliance bank' => 'FAB',
            'fcb' => 'FCB',
            'first capital' => 'FCB',
            'first capital bank' => 'FCB',
            'fnb' => 'FNB',
            'first national bank' => 'FNB',
            'indo' => 'Indo-Zambia',
            'indo zambia' => 'Indo-Zambia',
            'indo-zambia' => 'Indo-Zambia',
            'izb' => 'Indo-Zambia',
            'stanbic' => 'Stanbic',
            'stanbic bank' => 'Stanbic',
            'stanchart' => 'Stanchart',
            'standard chartered' => 'Stanchart',
            'uba' => 'UBA',
            'united bank for africa' => 'UBA',
            'zanaco' => 'Zanaco',
            'zambia national commercial' => 'Zanaco',
            'zicb' => 'ZICB',
            'zambia industrial commercial' => 'ZICB',
            'natsave' => 'Natsave',
            'national savings' => 'Natsave',
            'znbs' => 'ZNBS',
            'zambia national building' => 'ZNBS',
        ];

        foreach ($aliases as $needle => $canonical) {
            if (str_contains($clean, $needle)) {
                return $canonical;
            }
        }

        return trim($raw);
    }
}
