<?php

namespace Tests\Feature;

use App\Models\ApplianceCategory;
use App\Models\CalculationPeriod;
use App\Models\Household;
use App\Models\RecommendationHistory;
use App\Models\TariffRate;
use App\Models\User;
use App\Services\Calculation\EnergyCalculationEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B7 new rules, B8 recommendation status, B9 meter corrections, B10 tariffs and categories.
 */
class ManagementFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Household $household;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->household = Household::whereHas('appliances')->firstOrFail();
        $this->admin = User::where('role', 'admin')->firstOrFail();
    }

    protected function analyse(): CalculationPeriod
    {
        $this->actingAs($this->household->user)->post(route('households.reanalyze', $this->household))->assertRedirect();

        return $this->household->calculationPeriods()->latest('id')->firstOrFail();
    }

    protected function addAppliance(string $category, string $name, float $watt, float $hours, int $days = 30, float $factor = 1.0): void
    {
        $this->household->appliances()->create([
            'category_id' => ApplianceCategory::where('code', $category)->value('id'),
            'name' => $name,
            'power_watt' => $watt,
            'quantity' => 1,
            'daily_hours' => $hours,
            'days_per_month' => $days,
            'usage_factor' => $factor,
            'is_active' => true,
        ]);
    }

    // B7 — new knowledge

    public function test_seeded_household_triggers_kitchen_and_laundry_rules(): void
    {
        $codes = $this->analyse()->recommendations()->pluck('rule_code');

        $this->assertContains('R-RICE-01', $codes);
        $this->assertContains('R-IRON-01', $codes);
    }

    public function test_new_rules_cover_fridge_tv_dispenser_washer_and_heavy_kitchen_appliances(): void
    {
        $this->addAppliance('refrigeration', 'Kulkas Lama 1 Pintu', 180, 24, 30, 0.5);
        $this->addAppliance('entertainment', 'TV Tabung 29 Inch', 120, 10);
        $this->addAppliance('kitchen', 'Dispenser Air Panas Dingin', 350, 24, 30, 0.3);
        $this->addAppliance('laundry', 'Mesin Cuci 2 Tabung', 300, 1, 25);
        $this->addAppliance('kitchen', 'Microwave Oven', 1000, 1);

        $codes = $this->analyse()->recommendations()->pluck('rule_code');

        foreach (['R-FRIDGE-01', 'R-TV-01', 'R-DISP-01', 'R-WASH-01', 'R-KITCHEN-01'] as $code) {
            $this->assertContains($code, $codes, "$code should fire");
        }
    }

    public function test_router_on_all_day_is_standby_not_long_tv_use(): void
    {
        $codes = $this->analyse()->recommendations()->get()->groupBy('rule_code');

        // The 15 W router runs 24 h: R-VAMP-01 applies, R-TV-01 (>= 50 W, < 20 h) does not.
        $this->assertTrue($codes->has('R-VAMP-01'));
        $this->assertFalse($codes->has('R-TV-01'));
    }

    // B8 — recommendation status

    public function test_user_can_mark_a_recommendation_as_done_and_it_survives_reanalysis(): void
    {
        $period = $this->analyse();
        $rec = $period->recommendations()->where('rule_code', 'R-LIGHT-01')->firstOrFail();

        $this->from(route('analysis.index'))
            ->patch(route('recommendations.status', $rec), ['status' => 'implemented'])
            ->assertRedirect(route('analysis.index').'#rec-'.$rec->id)
            ->assertSessionHas('status');

        $this->analyse();

        $again = RecommendationHistory::where('calculation_period_id', $period->id)->where('rule_code', 'R-LIGHT-01')->firstOrFail();
        $this->assertNotSame($rec->id, $again->id);
        $this->assertSame('implemented', $again->status);
        $this->assertNotNull($again->status_changed_at);
    }

    public function test_inference_trace_writes_each_fired_rule_as_jika_maka(): void
    {
        $this->addAppliance('laundry', 'Setrika', 350, 1, 20);
        $this->analyse();

        $response = $this->get(route('analysis.index'))
            ->assertOk()
            ->assertSee('JIKA')
            ->assertSee('MAKA')
            ->assertSee("nama peralatan mengandung 'setrika'")
            ->assertSee('hari pemakaian ≥ 12 hari/bulan')
            ->assertSee('berikan rekomendasi “Setrika Dipakai Hampir Setiap Hari”')
            ->assertSee('hari pemakaian = 20 hari/bulan')
            // Category codes are shown by name everywhere, including the stored Bukti Inferensi text.
            ->assertSee('kategori = Penerangan &amp; Lampu', false)
            ->assertDontSee('kategori = lighting');

        // Every fired rule has at least one JIKA condition and one MAKA conclusion.
        $steps = $response->viewData('inferenceSteps');
        $this->assertNotEmpty($steps);
        foreach ($steps as $step) {
            $this->assertNotEmpty($step['if_then']['if'], $step['rule_code'].' has no JIKA part');
            $this->assertNotEmpty($step['if_then']['then'], $step['rule_code'].' has no MAKA part');
        }
    }

    public function test_done_recommendations_leave_potential_savings_and_show_progress(): void
    {
        $period = $this->analyse();
        $rec = $period->recommendations()->where('estimated_cost_saving', '>', 0)->firstOrFail();
        $before = (float) $period->recommendations()->sum('estimated_cost_saving');

        $this->patch(route('recommendations.status', $rec), ['status' => 'implemented']);

        $response = $this->get(route('analysis.index'))
            ->assertOk()
            ->assertSee('Tindak lanjut: 1 dari')
            ->assertSee('Buka lagi')
            ->assertSee('Perkiraan hemat dari saran yang sudah dijalankan');

        $this->assertEqualsWithDelta(
            $before - (float) $rec->estimated_cost_saving,
            $response->viewData('summary')->savingCost,
            0.01
        );
    }

    public function test_status_must_be_valid_and_only_the_owner_can_change_it(): void
    {
        $rec = $this->analyse()->recommendations()->firstOrFail();

        $this->patch(route('recommendations.status', $rec), ['status' => 'selesai'])->assertSessionHasErrors('status');

        $this->actingAs(User::factory()->create())
            ->patch(route('recommendations.status', $rec), ['status' => 'dismissed'])
            ->assertForbidden();

        $this->assertSame('active', $rec->fresh()->status);
    }

    // B9 — meter readings

    public function test_meter_reading_can_be_corrected_and_deleted(): void
    {
        $period = $this->analyse();
        $reading = app(EnergyCalculationEngine::class)->recordActualReading($this->household, 1000, 1500, now(), $period);

        $this->get(route('reports.index'))
            ->assertSee(route('meter-readings.destroy', $reading), false)
            ->assertSee('dialog-edit-meter-reading', false);

        $this->from(route('reports.index'))->put(route('meter-readings.update', $reading), [
            '_dialog' => 'dialog-edit-meter-reading',
            '_edit_id' => $reading->id,
            'reading_date' => now()->toDateString(),
            'meter_start_kwh' => 1000,
            'meter_end_kwh' => 1250,
            'actual_cost_billed' => 380000,
            'notes' => 'Salah ketik diperbaiki',
        ])->assertRedirect(route('reports.index'));

        $reading->refresh();
        $this->assertSame(250.0, (float) $reading->actual_kwh_consumed);
        $this->assertSame(round(250 - (float) $period->total_estimated_kwh, 2), (float) $reading->variance_kwh);
        $this->assertSame('Salah ketik diperbaiki', $reading->notes);

        $this->delete(route('meter-readings.destroy', $reading))->assertRedirect();
        $this->assertModelMissing($reading);
    }

    public function test_meter_correction_is_validated_and_protected(): void
    {
        $reading = app(EnergyCalculationEngine::class)->recordActualReading($this->household, 1000, 1500, now());

        $this->actingAs($this->household->user)
            ->put(route('meter-readings.update', $reading), ['reading_date' => now()->toDateString(), 'meter_start_kwh' => 1500, 'meter_end_kwh' => 1000])
            ->assertSessionHasErrors(['meter_end_kwh' => 'Angka meteran akhir tidak boleh lebih kecil dari angka meteran awal.']);

        $this->actingAs(User::factory()->create());
        $this->put(route('meter-readings.update', $reading), ['reading_date' => now()->toDateString(), 'meter_start_kwh' => 1, 'meter_end_kwh' => 2])->assertForbidden();
        $this->delete(route('meter-readings.destroy', $reading))->assertForbidden();
        $this->assertModelExists($reading);
    }

    // B10 — tariffs

    public function test_admin_can_add_a_tariff(): void
    {
        $this->actingAs($this->admin)->get(route('admin.tariffs.index'))->assertOk()->assertSee('R-1/TR-1300');

        $this->post(route('admin.tariffs.store'), [
            'code' => 'R-1/TR-3500',
            'name' => 'Rumah Tangga R-1/TR 3.500 VA',
            'power_limit_va' => 3500,
            'rate_per_kwh' => 1699.53,
            'base_fee' => 0,
            'valid_from' => '2026-10-01',
            'is_active' => '1',
        ])->assertRedirect(route('admin.tariffs.index'));

        $this->assertDatabaseHas('tariff_rates', ['code' => 'R-1/TR-3500', 'is_active' => true]);
    }

    public function test_changing_a_tariff_price_recalculates_households_on_it(): void
    {
        $period = $this->analyse();
        $tariff = $this->household->tariff;

        $this->actingAs($this->admin)->put(route('admin.tariffs.update', $tariff), [
            'code' => $tariff->code,
            'name' => $tariff->name,
            'power_limit_va' => (float) $tariff->power_limit_va,
            'rate_per_kwh' => 2000,
            'base_fee' => 0,
            'valid_from' => $tariff->valid_from->toDateString(),
            'is_active' => '1',
        ])->assertSessionHas('status', fn (string $m): bool => str_contains($m, 'dihitung ulang'));

        $period->refresh();
        $this->assertSame(2000.0, (float) $period->applied_rate_per_kwh);
        $this->assertEqualsWithDelta((float) $period->total_estimated_kwh * 2000, (float) $period->total_estimated_cost, 1);
    }

    public function test_used_tariff_is_deactivated_instead_of_deleted(): void
    {
        $used = $this->household->tariff;
        $unused = TariffRate::whereDoesntHave('households')->firstOrFail();

        $this->actingAs($this->admin)->delete(route('admin.tariffs.destroy', $used))->assertRedirect();
        $this->assertFalse($used->fresh()->is_active);

        $this->delete(route('admin.tariffs.destroy', $unused))->assertRedirect();
        $this->assertModelMissing($unused);
    }

    public function test_tariff_validation_messages_are_in_indonesian(): void
    {
        $this->actingAs($this->admin)->post(route('admin.tariffs.store'), [
            '_dialog' => 'dialog-add-tariff',
            'code' => '',
            'power_limit_va' => 50,
            'valid_from' => '2026-10-01',
            'valid_to' => '2026-01-01',
        ])->assertSessionHasErrors([
            'code' => 'Kode tarif wajib diisi.',
            'power_limit_va' => 'Batas daya (VA) minimal 100.',
            'valid_to' => 'Berlaku sampai harus tanggal yang sama dengan atau setelah berlaku mulai.',
        ]);
    }

    // B10 — categories

    public function test_admin_can_add_rename_and_delete_an_unused_category(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'code' => 'Water_Heater',
            'name' => 'Pemanas Air',
        ])->assertRedirect(route('admin.categories.index'));

        $category = ApplianceCategory::where('code', 'water_heater')->firstOrFail();

        $this->put(route('admin.categories.update', $category), ['code' => 'pemanas_air', 'name' => 'Pemanas Air Listrik'])->assertRedirect();
        $this->assertSame('pemanas_air', $category->fresh()->code);

        $this->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertModelMissing($category);
    }

    public function test_category_code_used_by_rules_or_appliances_cannot_change_and_used_category_cannot_be_deleted(): void
    {
        $cooling = ApplianceCategory::where('code', 'cooling')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk()->assertSee('R-COOL-01');

        $this->put(route('admin.categories.update', $cooling), ['code' => 'ac', 'name' => 'Pendingin'])
            ->assertSessionHasErrors('code');
        $this->assertSame('cooling', $cooling->fresh()->code);

        $this->put(route('admin.categories.update', $cooling), ['code' => 'cooling', 'name' => 'Pendingin Ruangan (AC)'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Pendingin Ruangan (AC)', $cooling->fresh()->name);

        $this->delete(route('admin.categories.destroy', $cooling))->assertSessionHas('error');
        $this->assertModelExists($cooling);
    }
}
