<?php

namespace App\Support;

/**
 * Plain-language explanations for payroll terms, shown by <x-ui.term> as a tap-to-open "?" tip.
 * Deliberately rate-free: percentages and ceilings live in the statutory rule versions and change.
 */
final class Glossary
{
    public const TERMS = [
        'paye' => ['PAYE', 'Pay As You Earn: income tax your employer deducts from your pay every month and pays to the Zambia Revenue Authority (ZRA) for you.'],
        'napsa' => ['NAPSA', 'National Pension Scheme Authority: your social security pension. A share of your pay is deducted each month and your employer adds a matching amount.'],
        'nhima' => ['NHIMA', 'National Health Insurance Management Authority: national health insurance. A small share of your basic pay is deducted and your employer adds a matching amount.'],
        'sdl' => ['SDL', 'Skills Development Levy: paid by the employer to fund skills training. It is not deducted from staff pay.'],
        'wcfcb' => ['WCFCB', "Workers' Compensation Fund Control Board: employer-paid cover for injuries and illness caused by work. It is not deducted from staff pay."],
        'tpin' => ['TPIN', 'Taxpayer Identification Number: the number ZRA gives every taxpayer. PAYE returns use it to credit the tax to the right person.'],
        'p9' => ['P9', 'Your yearly summary of pay and the PAYE deducted from it. Useful for your tax records and as proof of income.'],
        'gross' => ['Gross pay', 'Your total pay before anything is deducted: basic pay plus allowances, overtime and bonuses.'],
        'net' => ['Net pay', 'What you actually take home after tax, pension, health insurance and any other deductions.'],
        'deductions' => ['Deductions', 'Everything taken off gross pay: PAYE, NAPSA, NHIMA, loan or advance repayments and other agreed deductions.'],
        'gratuity' => ['Gratuity', 'A lump sum due at the end of a fixed-term contract, worked out as a percentage of the basic pay earned over the contract.'],
        'ytd' => ['YTD', 'Year to date: the total so far this calendar year.'],
    ];

    /** @return array{0: string, 1: string}|null [label, explanation] */
    public static function get(string $key): ?array
    {
        return self::TERMS[strtolower($key)] ?? null;
    }
}
