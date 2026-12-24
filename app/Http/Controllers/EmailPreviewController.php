<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use App\Mail\DocumentRequestedMail;
use App\Mail\EmployeePortalInviteMail;
use App\Mail\PayslipMail;
use App\Mail\TestMail;
use App\Mail\VerifyEmailMail;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Mail\Mailable;

/**
 * Renders each email template in the browser with sample (unsaved) data,
 * so admins can review the design without sending anything.
 */
class EmailPreviewController extends Controller
{
    public const TEMPLATES = [
        'payslip' => 'Payslip',
        'document-requested' => 'Document request',
        'test' => 'Test email',
        'verify-email' => 'Email verification',
        'employee-portal-invite' => 'Employee portal login',
    ];

    public function show(string $template): Mailable
    {
        $company = Tenant::company();
        $employee = new Employee([
            'staff_no' => 'EMP-000',
            'first_name' => 'Sample',
            'last_name' => 'Employee',
            'email' => 'employee@example.com',
        ]);

        return match ($template) {
            'payslip' => new PayslipMail($this->samplePayrollItem($employee), $company, 'preview.pdf'),
            'document-requested' => new DocumentRequestedMail($employee, $this->sampleDocuments(), $company),
            'test' => new TestMail($company),
            'verify-email' => new VerifyEmailMail(auth()->user(), '#'),
            'employee-portal-invite' => new EmployeePortalInviteMail(new \App\Models\User(['name' => 'Sample Employee', 'email' => 'employee@example.com']), $company, 'Xk7pQ2mR9vLa', '#'),
            default => abort(404),
        };
    }

    private function samplePayrollItem(Employee $employee): PayrollItem
    {
        // Same worked example as the landing page: K 15,000 gross under the default 2025/2026 bands.
        $item = new PayrollItem([
            'gross_pay' => 15000,
            'paye' => 3176,
            'napsa_employee' => 750,
            'nhima_employee' => 120,
            'voluntary_deductions_total' => 0,
            'total_deductions' => 4046,
            'net_pay' => 10954,
        ]);

        $run = new PayrollRun(['period' => now()->format('Y-m')]);
        $run->pay_date = now()->endOfMonth()->subDays(2);

        return $item->setRelation('employee', $employee)->setRelation('payrollRun', $run);
    }

    private function sampleDocuments()
    {
        return collect([
            new EmployeeDocument([
                'title' => 'ZRA TPIN Certificate',
                'instructions' => 'Upload your official ZRA Taxpayer Identification Number certificate for PAYE returns.',
                'due_date' => now()->addDays(7),
            ]),
            new EmployeeDocument([
                'title' => 'NAPSA Social Security Card',
                'instructions' => 'Upload your NAPSA membership card or SSN confirmation slip.',
                'due_date' => now()->addDays(14),
            ]),
        ]);
    }
}
