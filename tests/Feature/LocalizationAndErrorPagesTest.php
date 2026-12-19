<?php

namespace Tests\Feature;

use App\Models\CalculationPeriod;
use App\Models\ExpertRule;
use App\Models\Household;
use App\Models\RecommendationHistory;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocalizationAndErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->household = Household::whereHas('appliances')->first();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // A1 — deleting rules

    public function test_rule_used_in_history_is_deactivated_instead_of_crashing(): void
    {
        $this->actingAs($this->household->user)->get(route('analysis.index'))->assertOk();
        $rule = ExpertRule::findOrFail(RecommendationHistory::firstOrFail()->rule_id);

        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());

        $this->deleteJson('/api/admin/rules/'.$rule->id)
            ->assertOk()
            ->assertJsonPath('deleted', false)
            ->assertJsonPath('deactivated', true);

        $this->assertDatabaseHas('expert_rules', ['id' => $rule->id, 'is_active' => false]);
        $this->assertTrue(RecommendationHistory::where('rule_id', $rule->id)->exists());
    }

    public function test_unused_rule_is_really_deleted(): void
    {
        $rule = ExpertRule::firstOrFail();
        $this->assertFalse(RecommendationHistory::where('rule_id', $rule->id)->exists());

        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());

        $this->deleteJson('/api/admin/rules/'.$rule->id)
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertModelMissing($rule);
    }

    // A2 — Indonesian language

    public function test_app_uses_indonesian_locale(): void
    {
        $this->assertSame('id', app()->getLocale());
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $this->actingAs($this->household->user)
            ->from(route('appliances.index'))
            ->post(route('households.appliances.store', $this->household), [
                'name' => '',
                'power_watt' => 'abc',
                'daily_hours' => 30,
            ])
            ->assertSessionHasErrors([
                'name' => 'Nama wajib diisi.',
                'category_id' => 'Kategori wajib diisi.',
                'power_watt' => 'Daya (watt) harus berupa angka.',
                'daily_hours' => 'Jam pemakaian per hari maksimal 24 jam.',
            ]);
    }

    public function test_wrong_login_message_is_in_indonesian(): void
    {
        $this->post(route('login.attempt'), ['email' => 'tidakada@example.com', 'password' => 'salah123'])
            ->assertSessionHasErrors('email');

        $this->assertStringNotContainsString('credentials', session('errors')->first('email'));
    }

    public function test_period_names_use_indonesian_month_names(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 15, 10, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->household->user)->get(route('analysis.index'))->assertOk()->assertSee('Mei 2026');

        $this->assertSame('Mei 2026', CalculationPeriod::where('household_id', $this->household->id)->latest('id')->first()->period_name);
    }

    // A3 — timezone

    public function test_app_runs_on_western_indonesia_time(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', now()->timezoneName);
    }

    public function test_first_morning_of_the_month_counts_for_the_new_month(): void
    {
        // 1 June 2026 at 05:00 WIB is still 31 May in UTC.
        Carbon::setTestNow(Carbon::create(2026, 6, 1, 5, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->household->user)->get(route('analysis.index'))->assertOk();

        $period = CalculationPeriod::where('household_id', $this->household->id)->latest('id')->first();
        $this->assertSame('2026-06-01', $period->start_date->toDateString());
        $this->assertSame('Juni 2026', $period->period_name);
    }

    // A5 — error pages

    public function test_forbidden_page_is_branded_and_in_indonesian(): void
    {
        $appliance = $this->household->appliances->first();

        $this->actingAs(User::factory()->create())
            ->get(route('appliances.show', $appliance))
            ->assertForbidden()
            ->assertSee('Anda tidak punya akses ke halaman ini')
            ->assertSee('Ke Dashboard')
            ->assertDontSee('This action is unauthorized');
    }

    public function test_not_found_page_is_branded_and_in_indonesian(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('WattWise');

        $this->actingAs($this->household->user)
            ->get(route('appliances.show', 999999))
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_expired_session_page_explains_what_to_do(): void
    {
        // CSRF checks are skipped while testing, so trigger the same status directly.
        Route::get('/_uji-sesi-berakhir', fn () => abort(419));

        $this->get('/_uji-sesi-berakhir')
            ->assertStatus(419)
            ->assertSee('Sesi Anda sudah berakhir')
            ->assertSee('Masuk lagi');
    }
}
