<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\ZambiaPlaces;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LusakaTimeAndTownsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_app_runs_on_lusaka_time(): void
    {
        $this->assertSame('Africa/Lusaka', config('app.timezone'));
        $this->assertSame('Africa/Lusaka', date_default_timezone_get());
        $this->assertSame(120, now()->utcOffset());

        $user = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $user->touch();
        $this->assertSame(now()->format('Y-m-d H'), $user->fresh()->updated_at->format('Y-m-d H'));
    }

    public function test_all_ten_provinces_and_116_districts_are_listed(): void
    {
        $this->assertCount(10, ZambiaPlaces::provinces());
        $this->assertCount(116, ZambiaPlaces::towns());
        $this->assertSame('Copperbelt', ZambiaPlaces::provinceOf('Kitwe'));
        $this->assertSame('Southern', ZambiaPlaces::provinceOf('Livingstone'));
        $this->assertSame('Choma', ZambiaPlaces::capitals()['Southern']);
        $this->assertSame('Chinsali, Muchinga Province', ZambiaPlaces::label('Chinsali'));
        $this->assertNull(ZambiaPlaces::provinceOf('Johannesburg'));
    }

    public function test_company_town_is_saved_and_checked_against_the_list(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $company = CompanyProfile::findOrFail($admin->company_profile_id);
        $base = ['name' => $company->name, 'wcfcb_rate' => $company->wcfcb_rate ?? 0.01, 'pay_day' => $company->pay_day ?? 25];

        $this->actingAs($admin)->get(route('settings.index'))->assertOk()->assertSee('Muchinga Province')->assertSee('Shiwang&#039;andu', false);

        $this->actingAs($admin)->post(route('settings.company.update'), $base + ['town' => 'Atlantis'])->assertSessionHasErrors('town');
        $this->actingAs($admin)->post(route('settings.company.update'), $base + ['town' => 'Solwezi'])->assertSessionHasNoErrors();
        $this->assertSame('Solwezi', $company->fresh()->town);
    }

    public function test_marketing_pages_list_every_province_and_town(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('North-Western Province')->assertSee('Mpulungu');
        $this->get(route('llms'))->assertOk()->assertSee('Western Province (capital Mongu)')->assertSee('Itezhi-Tezhi')->assertSee('Africa/Lusaka');
    }
}
