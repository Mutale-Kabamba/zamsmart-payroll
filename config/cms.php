<?php

/*
|--------------------------------------------------------------------------
| Public website content (Super Admin CMS)
|--------------------------------------------------------------------------
|
| Every editable piece of text on the public site, grouped by page. Views
| read values with cms('key'); until the Super Admin saves a change, the
| "default" below is shown, so the site looks exactly as designed.
|
| Field types: text, textarea, richtext, email, url, toggle.
|
*/

$seo = fn (string $page, string $title, string $description) => [
    'Search engines & sharing' => [
        ['key' => "{$page}.meta_title", 'label' => 'Page title (browser tab & Google)', 'type' => 'text', 'default' => $title],
        ['key' => "{$page}.meta_description", 'label' => 'Meta description', 'type' => 'textarea', 'default' => $description, 'help' => 'Shown under the title in search results. Aim for 120–160 characters.'],
    ],
];

$hero = fn (string $page, string $title, string $subtitle, string $intro) => [
    'Page header' => [
        ['key' => "{$page}.hero_title", 'label' => 'Headline', 'type' => 'text', 'default' => $title],
        ['key' => "{$page}.hero_subtitle", 'label' => 'Headline — second line (light blue)', 'type' => 'text', 'default' => $subtitle],
        ['key' => "{$page}.hero_intro", 'label' => 'Introduction', 'type' => 'textarea', 'default' => $intro],
    ],
];

$slide = fn (int $n, string $title, string $subtitle, string $body) => [
    ['key' => "home.slide{$n}_title", 'label' => "Slide {$n} — headline", 'type' => 'text', 'default' => $title],
    ['key' => "home.slide{$n}_subtitle", 'label' => "Slide {$n} — second line", 'type' => 'text', 'default' => $subtitle],
    ['key' => "home.slide{$n}_body", 'label' => "Slide {$n} — text", 'type' => 'textarea', 'default' => $body],
];

$card = fn (int $n, string $title, string $body) => [
    ['key' => "home.feature{$n}_title", 'label' => "Card {$n} — title", 'type' => 'text', 'default' => $title],
    ['key' => "home.feature{$n}_body", 'label' => "Card {$n} — text", 'type' => 'textarea', 'default' => $body],
];

$step = fn (int $n, string $title, string $body) => [
    ['key' => "home.step{$n}_title", 'label' => "Step {$n} — title", 'type' => 'text', 'default' => $title],
    ['key' => "home.step{$n}_body", 'label' => "Step {$n} — text", 'type' => 'textarea', 'default' => $body],
];

return [

    'pages' => [

        'home' => [
            'label' => 'Home',
            'route' => 'home',
            'description' => 'Hero slider, feature highlights, the three-step workflow and the compliance strip.',
            'groups' => [
                'Hero slider' => array_merge(
                    $slide(1, 'Payroll', 'Done Right', 'Calculate PAYE, NAPSA and NHIMA automatically, catch errors before approval, and pay your team accurately every single month.'),
                    $slide(2, 'Compliance', 'Built In', 'Versioned ZRA tax bands, NAPSA ceilings and NHIMA rates, kept in line with the Employment Code Act No. 3 of 2019.'),
                    $slide(3, 'Payslips', 'Delivered Fast', 'Send professional PDF payslips in bulk by email, or share a secure, expiring link straight to WhatsApp.'),
                    $slide(4, 'Your Team', 'Self-Served', 'Installable offline-ready portal for payslips, P9 forms, leave, contract signing, apologies, and geofenced clock-in.'),
                    [
                        ['key' => 'home.hero_primary_label', 'label' => 'Main button label', 'type' => 'text', 'default' => 'Start Now'],
                        ['key' => 'home.hero_secondary_label', 'label' => 'Second button label', 'type' => 'text', 'default' => 'More Info'],
                    ],
                ),
                'Features section' => array_merge([
                    ['key' => 'home.features_heading', 'label' => 'Heading', 'type' => 'text', 'default' => 'Everything payroll needs.'],
                    ['key' => 'home.features_heading_accent', 'label' => 'Heading — light blue part', 'type' => 'text', 'default' => 'Nothing it doesn\'t.'],
                    ['key' => 'home.features_intro', 'label' => 'Introduction', 'type' => 'textarea', 'default' => 'One focused tool for HR teams, with a self-service portal for employees.'],
                ],
                    $card(1, 'Automatic statutory deductions', 'Progressive PAYE bands, NAPSA with ceiling, NHIMA, and optional USD contracts paid in kwacha at the run rate.'),
                    $card(2, 'Smart attendance & shifts', 'Weekly or rotating schedules, geofence-enforced clock-in, smart lunch deductions, 20-min post-COB auto clock-out, and shift alerts.'),
                    $card(3, 'Verifiable payslips & delivery', 'Send PDF payslips by queued email or 14-day WhatsApp links — each with a QR code anyone can verify at /verify.'),
                    $card(4, 'Offline-ready self-service portal', 'Installable PWA with separate Payslips, Leave, Docs, and Requests pages, contract e-signing, and leave balances.'),
                    $card(5, 'Loans, advances & contractors', 'Auto-deduct staff loans and salary advances, track contractor WHT payments, and bulk-import employees via Excel/CSV.'),
                    $card(6, 'Returns, payouts & controls', 'Compliance Centre with filing reminders, bank & mobile-money payout files, maker-checker approvals, and safe run reopen.'),
                ),
                'How it works section' => array_merge([
                    ['key' => 'home.steps_heading', 'label' => 'Heading', 'type' => 'text', 'default' => 'From draft to paid'],
                    ['key' => 'home.steps_heading_accent', 'label' => 'Heading — light blue part', 'type' => 'text', 'default' => 'in three steps.'],
                ],
                    $step(1, 'Create a run', 'Pick the period. Salaries, allowances and statutory deductions are calculated for every active employee.'),
                    $step(2, 'Review & approve', 'Resolve any flagged anomalies, adjust individual items, then approve the run with confidence.'),
                    $step(3, 'Pay & distribute', 'Export bank and statutory files, mark the run as paid and send payslips to your team.'),
                ),
                'Compliance strip' => [
                    ['key' => 'home.compliance_label', 'label' => 'Label above the logos', 'type' => 'text', 'default' => 'Designed around Zambian requirements'],
                ],
            ] + $seo('home', 'ZamSmart Payroll — Zambia-Compliant Payroll & Payslips', 'Run accurate, Zambia-compliant payroll in minutes. PAYE, NAPSA and NHIMA calculated automatically, payslips delivered by email or WhatsApp.'),
        ],

        'features' => [
            'label' => 'Features',
            'route' => 'features',
            'description' => 'Header and search-engine text of the Features page.',
            'groups' => $hero('features', 'Every Feature', 'Built for Zambian Payroll', 'From the first calculation to the last payslip, ZamSmart covers the full payroll cycle for HR teams, with a self-service portal for every employee.')
                + $seo('features', 'Features — ZamSmart Payroll', 'Statutory calculations, anomaly detection, payslip delivery, employee self-service, document management and statutory exports, built for Zambian employers.'),
        ],

        'how-it-works' => [
            'label' => 'How it Works',
            'route' => 'how-it-works',
            'description' => 'Header and search-engine text. The questions at the bottom are managed under FAQs.',
            'groups' => $hero('how-it-works', 'From Draft to Paid', 'In Four Clear Steps', 'Set up your company once. After that, every month follows the same simple workflow, with checks built in at each step so nothing slips through.')
                + ['FAQ section' => [
                    ['key' => 'how-it-works.faq_heading', 'label' => 'Heading', 'type' => 'text', 'default' => 'Common'],
                    ['key' => 'how-it-works.faq_heading_accent', 'label' => 'Heading — light blue part', 'type' => 'text', 'default' => 'questions.'],
                ]]
                + $seo('how-it-works', 'How it Works — ZamSmart Payroll', 'Set up once, then run payroll in three steps: create a draft, review and approve, pay and distribute payslips.'),
        ],

        'compliance' => [
            'label' => 'Compliance',
            'route' => 'compliance',
            'description' => 'Header and search-engine text. Rates come live from Statutory Rules.',
            'groups' => $hero('compliance', 'Compliance', 'Without the Guesswork', 'ZamSmart is built around Zambian payroll law and statutory bodies. Rates are stored as dated rule versions, so every run uses the rules that applied on its pay date.')
                + $seo('compliance', 'Compliance — ZamSmart Payroll', 'How ZamSmart Payroll handles ZRA PAYE, NAPSA, NHIMA, minimum wages and the Employment Code Act No. 3 of 2019.'),
        ],

        'contact' => [
            'label' => 'Contact',
            'route' => 'contact.show',
            'description' => 'Header and intro. Email, phone and office come from Site settings.',
            'groups' => $hero('contact', 'Let’s talk', 'payroll.', 'Have a question about ZRA PAYE, NAPSA, NHIMA, onboarding your team, or booking a live demo? Send us a message and our Lusaka team will respond promptly.')
                + ['Direct channels' => [
                    ['key' => 'contact.channels_heading', 'label' => 'Heading', 'type' => 'text', 'default' => 'Reach our team'],
                    ['key' => 'contact.channels_heading_accent', 'label' => 'Heading — light blue part', 'type' => 'text', 'default' => 'directly.'],
                    ['key' => 'contact.channels_intro', 'label' => 'Introduction', 'type' => 'textarea', 'default' => 'Whether you\'re an HR officer, accountant, or business founder evaluating ZamSmart Payroll, we\'re happy to help.'],
                    ['key' => 'contact.success_message', 'label' => 'Message shown after sending', 'type' => 'text', 'default' => 'Your message has been sent and our team will get back to you shortly.'],
                ]]
                + $seo('contact', 'Contact Us — ZamSmart Payroll', 'Get in touch with the ZamSmart Payroll team in Zambia for demos, employer onboarding, compliance questions, or support.'),
        ],

        'publications' => [
            'label' => 'Publications',
            'route' => 'publications.index',
            'description' => 'Header of the News & Documents page. Items are managed under Publications.',
            'groups' => $hero('publications', 'Publications', 'News & Documents', 'Payroll and tax updates for Zambian employers, ZamSmart product news, and guides, circulars and forms to download.')
                + $seo('publications', 'Publications — News & Documents — ZamSmart Payroll', 'ZamSmart Payroll news, Zambian payroll and tax updates, and downloadable guides, circulars and forms for employers.'),
        ],

        'cta' => [
            'label' => 'Call-to-action banner',
            'route' => 'features',
            'description' => 'The blue "Start Now" banner near the bottom of most pages.',
            'groups' => [
                'Banner' => [
                    ['key' => 'cta.title', 'label' => 'Headline', 'type' => 'text', 'default' => 'Ready to run'],
                    ['key' => 'cta.subtitle', 'label' => 'Headline — second line (light blue)', 'type' => 'text', 'default' => 'your next payroll?'],
                    ['key' => 'cta.body', 'label' => 'Text', 'type' => 'textarea', 'default' => 'Sign in to manage employees, run payroll and send payslips, all in one place.'],
                    ['key' => 'cta.button_label', 'label' => 'Button label', 'type' => 'text', 'default' => 'Start Now'],
                ],
            ],
        ],
    ],

    /*
    | Legal documents: the body is edited in the rich text editor. Until it is
    | saved, the built-in text from resources/views/marketing/legal is shown.
    */
    'legal' => [
        'terms' => ['label' => 'Terms & Conditions', 'route' => 'legal.terms', 'view' => 'marketing.legal.terms'],
        'privacy' => ['label' => 'Privacy Policy', 'route' => 'legal.privacy', 'view' => 'marketing.legal.privacy'],
        'data-policy' => ['label' => 'Data & Security Policy', 'route' => 'legal.data-policy', 'view' => 'marketing.legal.data-policy'],
        'cookies' => ['label' => 'Cookie Policy', 'route' => 'legal.cookies', 'view' => 'marketing.legal.cookies'],
        'dpa' => ['label' => 'Data Processing Agreement', 'route' => 'legal.dpa', 'view' => 'marketing.legal.dpa'],
    ],

    'settings' => [
        'Contact details' => [
            ['key' => 'site.email', 'label' => 'Public email address', 'type' => 'email', 'default' => 'zamsmartpayroll@gmail.com'],
            ['key' => 'site.email_note', 'label' => 'Email — note', 'type' => 'text', 'default' => 'Typically answered within 1 business day'],
            ['key' => 'site.phone', 'label' => 'Phone (as displayed)', 'type' => 'text', 'default' => '+260 772 640 546'],
            ['key' => 'site.whatsapp_greeting', 'label' => 'WhatsApp — pre-filled message', 'type' => 'text', 'default' => 'Hello ZamSmart Payroll, I would like to inquire about your payroll system.'],
            ['key' => 'site.hours', 'label' => 'Office hours', 'type' => 'text', 'default' => 'Mon – Fri, 08:00 – 17:00 CAT'],
            ['key' => 'site.office', 'label' => 'Office — city', 'type' => 'text', 'default' => 'Lusaka, Zambia'],
            ['key' => 'site.office_detail', 'label' => 'Office — area / address', 'type' => 'text', 'default' => 'Cairo Road Business District'],
        ],
        'Enquiries' => [
            ['key' => 'site.inquiry_email', 'label' => 'Send new enquiry alerts to', 'type' => 'email', 'default' => 'zamsmartpayroll@gmail.com', 'help' => 'Every contact-form message is saved in Enquiries; this address also gets an email alert.'],
        ],
        'Footer' => [
            ['key' => 'site.footer_about', 'label' => 'About text', 'type' => 'textarea', 'default' => 'Zambia-compliant payroll and payslips for growing teams. PAYE, NAPSA and NHIMA handled automatically.'],
            ['key' => 'site.footer_tagline', 'label' => 'Bottom line', 'type' => 'text', 'default' => 'ZRA PAYE · NAPSA · NHIMA · Employment Code Act No. 3 of 2019'],
        ],
        'Social media' => [
            ['key' => 'site.social_facebook', 'label' => 'Facebook URL', 'type' => 'url', 'default' => ''],
            ['key' => 'site.social_linkedin', 'label' => 'LinkedIn URL', 'type' => 'url', 'default' => ''],
            ['key' => 'site.social_x', 'label' => 'X (Twitter) URL', 'type' => 'url', 'default' => ''],
            ['key' => 'site.social_instagram', 'label' => 'Instagram URL', 'type' => 'url', 'default' => ''],
            ['key' => 'site.social_youtube', 'label' => 'YouTube URL', 'type' => 'url', 'default' => ''],
        ],
        'Announcement bar' => [
            ['key' => 'site.announcement_enabled', 'label' => 'Show a bar at the top of every public page', 'type' => 'toggle', 'default' => '0'],
            ['key' => 'site.announcement_text', 'label' => 'Message', 'type' => 'text', 'default' => ''],
            ['key' => 'site.announcement_link_label', 'label' => 'Link label', 'type' => 'text', 'default' => 'Learn more'],
            ['key' => 'site.announcement_link_url', 'label' => 'Link URL', 'type' => 'url', 'default' => ''],
        ],
    ],
];
