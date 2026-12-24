<?php

namespace Tests\Feature;

use App\Mail\PayslipMail;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_run_full_payroll_lifecycle_export_and_dispatch(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        // 1. Admin dashboard & views render cleanly
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/employees')->assertOk();
        $this->actingAs($admin)->get('/leave')->assertOk();
        $this->actingAs($admin)->get('/settings')->assertOk();

        // 2. Generate draft payroll for 2026-12
        $response = $this->actingAs($admin)->post('/payroll', [
            'period' => '2026-12',
        ]);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();
        $response->assertRedirect(route('payroll.show', $run));

        $this->assertEquals(4, $run->items()->count());
        $this->assertGreaterThan(0, $run->total_net);

        // 3. Adjust an item (add overtime & bonus) and recalculate
        $item = $run->items()->firstOrFail();
        $initialGross = $item->gross_pay;
        $this->actingAs($admin)->patch(route('payroll.items.update', $item), [
            'unpaid_leave_days' => 0,
            'overtime_normal_hours' => 8,
            'overtime_holiday_hours' => 0,
            'bonus' => 1000,
        ])->assertRedirect();

        $item->refresh();
        $this->assertGreaterThan($initialGross, $item->gross_pay);

        // 4. Approve payroll run -> generates PDFs & freezes snapshots
        $this->actingAs($admin)->post(route('payroll.approve', $run))->assertRedirect();
        $run->refresh();
        $this->assertEquals('approved', $run->status);
        $this->assertNotNull($item->fresh()->snapshot);
        $this->assertNotNull($item->fresh()->pdf_path);

        // 5. Export all 4 statutory & bank CSV schedules
        foreach (['zra-paye', 'napsa', 'nhima', 'bank-batch'] as $type) {
            $exportResp = $this->actingAs($admin)->get(route('payroll.export', [$run, $type]));
            $exportResp->assertOk();
            $this->assertStringContainsString('text/csv', (string) $exportResp->headers->get('content-type'));
        }

        // 6. Email dispatch & WhatsApp share link
        $this->actingAs($admin)->post(route('payroll.items.email', $item))->assertRedirect();
        Mail::assertSent(PayslipMail::class);

        $waResp = $this->actingAs($admin)->get(route('payroll.items.whatsapp', $item));
        $waResp->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/260', (string) $waResp->headers->get('Location'));
    }

    public function test_employee_portal_access_and_admin_route_protection(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        // Approve a payroll run first so employee has a payslip in vault
        $this->actingAs($admin)->post('/payroll', ['period' => '2026-12']);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();
        $this->actingAs($admin)->post(route('payroll.approve', $run));

        // Employee can access ESS portal, submit leave, and download P9
        $this->actingAs($employeeUser)->get('/portal')->assertOk()->assertSee('2026-12');
        $this->actingAs($employeeUser)->get('/portal/p9/2026')->assertOk();

        $this->actingAs($employeeUser)->post('/portal/leave', [
            'leave_type' => 'annual',
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
            'days' => 3,
            'reason' => 'Personal rest',
        ])->assertRedirect();

        // Employee is forbidden from admin routes
        $this->actingAs($employeeUser)->get('/employees')->assertForbidden();
        $this->actingAs($employeeUser)->get('/payroll')->assertForbidden();

        // Employee can download their own payslip, but NOT another employee's payslip
        $ownItem = PayrollItem::where('employee_id', $employeeUser->employee->id)->firstOrFail();
        $otherItem = PayrollItem::where('employee_id', '!=', $employeeUser->employee->id)->firstOrFail();

        $this->actingAs($employeeUser)->get(route('payslips.download', $ownItem))->assertOk();
        $this->actingAs($employeeUser)->get(route('payslips.download', $otherItem))->assertForbidden();
    }
}
