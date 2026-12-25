# ZamSmart Payroll

Zambia-compliant, multi-employer payroll and HR for SMEs. It is built with Laravel 13, PHP 8.3, Blade, Tailwind and Alpine.js, with DomPDF for payslips.

Each employer signs up and is verified by ZamSmart. After that, it runs its own payroll in an isolated workspace:
- employees and contracts;
- payroll runs with live recalculation;
- ZRA PAYE, NAPSA, NHIMA, SDL and WCFCB returns;
- payslips by PDF, email and WhatsApp;
- leave, a document vault and an employee self-service portal.

The ZamSmart Super Admin console verifies employers, maintains the national statutory rule sets and runs the public website (CMS, publications, enquiries). It never sees employer payroll data.

## Highlights

- **Statutory engine:** rule sets are versioned by effective date (PAYE bands, NAPSA ceiling, NHIMA, SDL, minimum wages). Approving a run locks it, freezes a payslip snapshot and accrues leave.
- **Smart checks before approval:** zero or negative net pay, below minimum wage, duplicate bank accounts, missing deduction consent (ECA s.68), net-pay swings, overtime spikes, missing statutory IDs and expiring contracts.
- **Maker-checker:** with dual approval on and more than one admin, whoever prepared or last changed a run cannot approve it.
- **Exports:** ZRA PAYE, NAPSA, NHIMA, SDL, WCFCB, bank/mobile-money batch, GL journal, variance and gratuity ledger. Each comes as CSV or Excel. Excel keeps NRC, SSN, TPIN and account numbers as text.
- **Background email:** payslip emails go out on the queue, with a live progress bar.

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
php artisan queue:work   # in a second terminal, so payslip emails are sent
```

Demo logins (password `password`):

| Role | Email |
| --- | --- |
| Super Admin | superadmin@zamsmart.co.zm |
| Employer admin | admin@zamsmart.co.zm |
| Employee | mwansa@zamsmart.co.zm |
| Pending employer | owner@kafuevalley.example |

Run the tests with `php artisan test`.

## Deploying

1. `composer install --no-dev --optimize-autoloader`
2. `php artisan migrate --force` (the app runs on Lusaka time, `APP_TIMEZONE=Africa/Lusaka`; the first migrate after upgrading moves stored UTC timestamps forward 2 hours, so back up the database first)
3. `php artisan optimize:clear`
4. Add **one cron entry**. It runs scheduled tasks and works through the email queue every minute:
   ```
   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Create the first Super Admin: `php artisan zamsmart:create-super-admin --invite`

Mail settings (Gmail SMTP or another provider) live in `.env`. Never commit `.env`.
