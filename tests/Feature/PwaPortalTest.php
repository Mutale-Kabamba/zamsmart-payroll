<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Tenant;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Tenant::forget();
        parent::tearDown();
    }

    public function test_manifest_icons_offline_page_and_worker_are_in_place(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#05214f', $manifest['theme_color']);
        $this->assertStringStartsWith('/dashboard', $manifest['start_url']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
        $this->assertFileExists(public_path('offline.html'));

        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("'clear-private'", $sw);
        $this->assertStringContainsString("const PORTAL_PAGES = ['/portal', '/portal/payslips', '/portal/leave', '/portal/documents', '/portal/requests'];", $sw, 'Only the portal pages are cached, never staff pages.');
        $this->assertStringContainsString('PORTAL_PAGES.includes(new URL(response.url).pathname)', $sw, 'A redirect to the sign-in page is never cached.');
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
    }

    public function test_employees_get_the_app_and_tab_bar_staff_do_not(): void
    {
        $portal = $this->actingAs($this->employee)->get(route('portal.index'))->assertOk();
        $portal->assertSee('rel="manifest"', false)->assertSee("register('/sw.js'", false)
            ->assertSee('aria-label="Portal sections"', false);
        foreach (['portal.payslips', 'portal.leave', 'portal.documents', 'portal.requests'] as $page) {
            $portal->assertSee('href="'.route($page).'"', false);
            $this->actingAs($this->employee)->get(route($page))->assertOk()->assertSee('aria-label="Portal sections"', false)->assertSee("register('/sw.js'", false);
        }
        $this->actingAs($this->employee)->get(route('portal.payslips'))->assertSee('cache-payslips', false);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertDontSee("register('/sw.js'", false)
            ->assertDontSee('aria-label="Portal sections"', false);
    }

    public function test_sign_in_page_and_sign_out_clear_offline_copies(): void
    {
        $this->get(route('login'))->assertOk()->assertSee("startsWith('zs-private')", false);
        $this->actingAs($this->employee)->get(route('portal.index'))->assertSee('zsClearPrivate()', false);
    }

    public function test_offline_punches_use_the_phone_time_within_limits_and_are_flagged(): void
    {
        $this->admin->company->update(['attendance_enabled' => true]);
        Carbon::setTestNow('2026-12-15 12:00:00');

        $this->actingAs($this->employee)->postJson(route('portal.attendance.clock-in'), ['client_time' => '2026-12-15T07:58:00+02:00'])
            ->assertOk()->assertJsonFragment(['message' => 'Clocked in at 07:58. Sent after you were offline, so HR will check it.']);

        Tenant::set($this->admin->company);
        $record = AttendanceRecord::firstOrFail();
        $this->assertSame('2026-12-15 07:58', $record->clock_in_at->setTimezone('Africa/Lusaka')->format('Y-m-d H:i'));
        $this->assertSame('offline', $record->source);
        $this->assertTrue($record->isFlagged());

        $this->actingAs($this->employee)->postJson(route('portal.attendance.clock-out'), ['client_time' => '2026-12-15T11:30:00+02:00'])->assertOk();
        $this->assertEqualsWithDelta(3.53, $record->fresh()->hours_worked, 0.01);

        // Too old, or in the future: refused, so the queue cannot rewrite history.
        $this->actingAs($this->employee)->postJson(route('portal.attendance.clock-in'), ['client_time' => '2026-12-13T08:00:00+02:00'])->assertStatus(422);
        $this->actingAs($this->employee)->postJson(route('portal.attendance.clock-in'), ['client_time' => '2026-12-15T18:00:00+02:00'])->assertStatus(422);
    }
}
