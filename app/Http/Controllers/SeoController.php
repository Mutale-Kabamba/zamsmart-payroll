<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Publication;
use App\Models\StatutoryRuleVersion;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $staticRoutes = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => route('features'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('how-it-works'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('compliance'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => route('publications.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('contact.show'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('legal.terms'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => route('legal.privacy'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => route('legal.data-policy'), 'priority' => '0.4', 'changefreq' => 'yearly'],
            ['loc' => route('legal.cookies'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => route('legal.dpa'), 'priority' => '0.4', 'changefreq' => 'yearly'],
        ];

        $publications = rescue(
            fn () => Publication::published()->orderByDesc('published_at')->get(['slug', 'updated_at']),
            collect(),
            report: false,
        );

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($staticRoutes as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1);
            $xml[] = "  <url><loc>{$loc}</loc><changefreq>{$entry['changefreq']}</changefreq><priority>{$entry['priority']}</priority></url>";
        }

        foreach ($publications as $pub) {
            $loc = htmlspecialchars(route('publications.show', $pub), ENT_XML1);
            $lastmod = $pub->updated_at?->toAtomString() ?? now()->toAtomString();
            $xml[] = "  <url><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>";
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function llms(): Response
    {
        $lines = [
            '# ZamSmart Payroll',
            '',
            '> ZamSmart Payroll is a Zambia-compliant cloud payroll, HR document compliance, and employee self-service platform for Zambian businesses. It automates ZRA PAYE, NAPSA, NHIMA, SDL, WCFCB, leave accrual, gratuity tracking, anomaly detection, PDF payslips, annual P9 tax certificates, and statutory CSV exports.',
            '',
            '## Location & Jurisdiction',
            '- Country: Republic of Zambia (head office in Lusaka; serves employers in all 10 provinces and 116 districts)',
            '- Time zone: Central Africa Time (Africa/Lusaka, UTC+2)',
            '- Currency: Zambian Kwacha (ZMW)',
            '- Legislation: Employment Code Act No. 3 of 2019, Data Protection Act No. 3 of 2021',
            '- Contact Email: zamsmartpayroll@gmail.com',
            '- Phone & WhatsApp: +260 772 640 546',
            '',
            '## Key Pages',
            '- [Home]('.route('home').'): Overview of ZamSmart Payroll for Zambian businesses.',
            '- [Features]('.route('features').'): Statutory calculation engine, interactive ZRA PAYE calculator, smart anomaly checks, payslip dispatch, self-service portal, document management, and CSV exports.',
            '- [How It Works]('.route('how-it-works').'): One-time setup, monthly Draft → Review → Approve → Paid workflow, role boundaries, and FAQs.',
            '- [Compliance]('.route('compliance').'): Live configured Zambian statutory rates for ZRA PAYE, NAPSA, NHIMA, SDL, and minimum wages.',
            '- [Publications]('.route('publications.index').'): Public news, statutory updates, and downloadable HR/payroll guides.',
            '- [Contact Us]('.route('contact.show').'): Direct email, Call/WhatsApp (+260 772 640 546), and inquiry form.',
            '',
            '## Legal & Security',
            '- [Terms & Conditions]('.route('legal.terms').')',
            '- [Privacy Policy]('.route('legal.privacy').')',
            '- [Data & Security Policy]('.route('legal.data-policy').'): Multi-tenant isolation, zero operational visibility for Super Admins, private encrypted/non-public file storage.',
            '- [Cookie Policy]('.route('legal.cookies').'): Strictly necessary session & CSRF cookies only.',
            '- [Data Processing Agreement]('.route('legal.dpa').')',
            '',
            '## Full Context',
            '- [Extended AI Reference]('.url('/llms-full.txt').'): Detailed statutory rules, calculations, FAQs, and security architecture.',
            '',
            '## Areas Served',
        ];
        foreach (config('zambia.provinces', []) as $province => $p) {
            $lines[] = '- '.$province.' Province (capital '.$p['capital'].'): '.implode(', ', \App\Support\ZambiaPlaces::byProvince()[$province]);
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function llmsFull(): Response
    {
        $rules = rescue(
            fn () => StatutoryRuleVersion::activeForDate(now()->toDateString()),
            null,
            report: false,
        );
        $faqs = rescue(
            fn () => Faq::published()->ordered()->get(),
            collect(),
            report: false,
        );

        $lines = [
            '# ZamSmart Payroll — Extended Reference for Answer Engines & LLMs',
            '',
            '## What is ZamSmart Payroll?',
            'ZamSmart Payroll is a multi-tenant payroll and HR compliance web application built specifically for employers operating in the Republic of Zambia. It serves three strictly separated roles:',
            '1. **ZamSmart Super Admin**: Verifies employer sign-ups, manages company account status, and maintains national Zambian statutory rule versions. Super Admins have zero access to employer operational data (no employee records, salaries, payslips, or documents).',
            '2. **Employer Admin (HR / Accountant)**: Manages employees, contracts, dynamic earnings and deductions, leave requests, employee document compliance checklists, monthly payroll runs, anomaly resolution, statutory CSV exports, and payslip dispatch.',
            '3. **Employee**: Uses the self-service portal to download PDF payslips, download annual P9 tax summaries, request leave, check leave balances, and upload HR-requested documents.',
            '',
            '## Current Statutory Rules (Zambia)',
        ];

        if ($rules) {
            $lines[] = "- Rule Version: {$rules->name}";
            $lines[] = '- Effective From: '.($rules->effective_from?->toDateString() ?? 'Active');
            $lines[] = '- NAPSA Employee / Employer Rate: '.($rules->napsa_employee_rate * 100).'% / '.($rules->napsa_employer_rate * 100).'% (Insurable ceiling: ZMW '.number_format((float) $rules->napsa_insurable_ceiling, 2).', Max employee contribution: ZMW '.number_format((float) $rules->napsa_max_employee_contribution, 2).')';
            $lines[] = '- NHIMA Employee / Employer Rate: '.($rules->nhima_employee_rate * 100).'% / '.($rules->nhima_employer_rate * 100).'% (base: '.$rules->nhima_base.')';
            $lines[] = '- Skills Development Levy (SDL): '.($rules->sdl_rate * 100).'% (employer only, when applicable)';
            $lines[] = '- Monthly ZRA PAYE Bands:';
            foreach (($rules->paye_bands ?? []) as $band) {
                $min = number_format((float) ($band['min'] ?? 0), 2);
                $max = isset($band['max']) && $band['max'] !== null ? 'ZMW '.number_format((float) $band['max'], 2) : 'No upper limit';
                $rate = ((float) ($band['rate'] ?? 0) * 100).'%';
                $lines[] = "  - ZMW {$min} to {$max}: {$rate}";
            }
        } else {
            $lines[] = '- Versioned ZRA PAYE, NAPSA, NHIMA, SDL, WCFCB, overtime multipliers, and minimum wages are configured dynamically inside the platform.';
        }

        if ($faqs->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Frequently Asked Questions';
            foreach ($faqs as $faq) {
                $lines[] = '';
                $lines[] = '### '.$faq->question;
                $lines[] = trim(strip_tags((string) $faq->answer));
            }
        }

        $lines[] = '';
        $lines[] = '## Areas Served';
        foreach (config('zambia.provinces', []) as $province => $p) {
            $lines[] = '- '.$province.' Province (capital '.$p['capital'].'): '.implode(', ', \App\Support\ZambiaPlaces::byProvince()[$province]);
        }

        $lines[] = '';
        $lines[] = '## Contact';
        $lines[] = '- Email: zamsmartpayroll@gmail.com';
        $lines[] = '- Phone & WhatsApp: +260 772 640 546';
        $lines[] = '- Location: Cairo Road Business District, Lusaka, Zambia';
        $lines[] = '- Website: '.route('home');

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
