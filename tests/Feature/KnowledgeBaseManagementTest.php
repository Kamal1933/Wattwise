<?php

namespace Tests\Feature;

use App\Models\ExpertRule;
use App\Models\Household;
use App\Models\RecommendationHistory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * B6: administrators manage IF–THEN rules from the web.
 */
class KnowledgeBaseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->household = Household::whereHas('appliances')->firstOrFail();
    }

    /**
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function adminRoutes(): array
    {
        return [
            'rules list' => ['get', 'dashboard.rules', []],
            'rule form' => ['get', 'dashboard.rules.create', []],
            'store rule' => ['post', 'dashboard.rules.store', []],
            'tariffs' => ['get', 'admin.tariffs.index', []],
            'store tariff' => ['post', 'admin.tariffs.store', []],
            'categories' => ['get', 'admin.categories.index', []],
            'store category' => ['post', 'admin.categories.store', []],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_regular_users_cannot_open_admin_pages(string $method, string $route, array $params): void
    {
        $this->actingAs($this->household->user)->{$method}(route($route, $params))->assertForbidden();
    }

    public function test_admin_sees_admin_menu_and_rule_actions(): void
    {
        $rule = ExpertRule::where('rule_code', 'R-COOL-01')->firstOrFail();

        $this->actingAs($this->admin)->get(route('dashboard.rules'))
            ->assertOk()
            ->assertSee(route('dashboard.rules.create'), false)
            ->assertSee(route('dashboard.rules.edit', $rule), false)
            ->assertSee(route('admin.tariffs.index'), false)
            ->assertSee(route('admin.categories.index'), false);

        $this->actingAs($this->household->user)->get(route('dashboard'))
            ->assertDontSee(route('admin.tariffs.index'), false);
    }

    public function test_admin_can_create_a_rule_with_and_or_groups_from_the_web(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard.rules.create'))->assertOk()->assertSee('JIKA')->assertSee('MAKA');

        $this->post(route('dashboard.rules.store'), $this->payload([
            'conditions' => [
                ['condition_group' => 1, 'parameter_name' => 'category_code', 'operator' => '==', 'comparison_value' => 'kitchen'],
                ['condition_group' => 1, 'parameter_name' => 'daily_hours', 'operator' => '>=', 'comparison_value' => '3'],
                ['condition_group' => 2, 'parameter_name' => 'power_watt', 'operator' => '>=', 'comparison_value' => '2000'],
                ['condition_group' => 3, 'parameter_name' => '', 'operator' => '>=', 'comparison_value' => ''], // empty row is ignored
            ],
        ]))->assertRedirect(route('dashboard.rules').'#R-TEST-01');

        $rule = ExpertRule::where('rule_code', 'R-TEST-01')->firstOrFail();
        $this->assertCount(3, $rule->conditions);
        $this->assertSame(2, $rule->conditions->last()->condition_group);
        $this->assertSame(12.5, $rule->saving_percent);

        $this->get(route('dashboard.rules'))->assertSee('R-TEST-01')->assertSee('Estimasi hemat 13% dari kWh peralatan');
    }

    public function test_new_rule_is_used_by_the_next_analysis_with_its_saving_percent(): void
    {
        $this->actingAs($this->admin)->post(route('dashboard.rules.store'), $this->payload([
            'conditions' => [['condition_group' => 1, 'parameter_name' => 'category_code', 'operator' => '==', 'comparison_value' => 'lighting']],
            'saving_percent' => 50,
        ]))->assertRedirect();

        $this->actingAs($this->household->user)
            ->post(route('households.reanalyze', $this->household))
            ->assertRedirect();

        $recommendation = RecommendationHistory::where('rule_code', 'R-TEST-01')->firstOrFail();
        $item = $this->household->calculationPeriods()->latest('id')->first()->items()
            ->whereHas('appliance', fn ($q) => $q->where('name', 'like', 'Lampu Pijar%'))->firstOrFail();

        $this->assertEqualsWithDelta((float) $item->monthly_kwh * 0.5, (float) RecommendationHistory::where('rule_code', 'R-TEST-01')->where('context_key', 'appliance:'.$item->appliance_id)->value('estimated_kwh_saving'), 0.02);
        $this->assertNotNull($recommendation->context_key);
    }

    public function test_invalid_rules_are_rejected_with_clear_messages(): void
    {
        $this->actingAs($this->admin)->post(route('dashboard.rules.store'), $this->payload([
            'rule_code' => 'r test',
            'conditions' => [['condition_group' => 1, 'parameter_name' => 'daily_hours', 'operator' => '>=', 'comparison_value' => 'banyak']],
        ]))->assertSessionHasErrors([
            'rule_code' => 'Kode aturan hanya boleh berisi huruf besar, angka, dan tanda hubung (contoh: R-TV-01).',
            'conditions.0.comparison_value',
        ]);

        $this->post(route('dashboard.rules.store'), $this->payload(['conditions' => []]))
            ->assertSessionHasErrors(['conditions' => 'Isi minimal satu kondisi JIKA.']);

        $this->post(route('dashboard.rules.store'), $this->payload(['produces_recommendation' => '0', 'conclusion_fact' => '']))
            ->assertSessionHasErrors(['conclusion_fact' => 'Aturan yang tidak menghasilkan rekomendasi wajib menyimpulkan sebuah fakta.']);

        $this->assertDatabaseMissing('expert_rules', ['rule_code' => 'R-TEST-01']);
    }

    public function test_admin_can_edit_a_rule_and_replace_its_conditions(): void
    {
        $rule = ExpertRule::where('rule_code', 'R-COOL-01')->firstOrFail();

        $this->actingAs($this->admin)->get(route('dashboard.rules.edit', $rule))
            ->assertOk()
            ->assertSee('value="R-COOL-01"', false)
            ->assertSee('value="cooling"', false);

        $this->put(route('dashboard.rules.update', $rule), $this->payload([
            'rule_code' => 'R-COOL-01',
            'title' => 'AC menyala lama',
            'conditions' => [
                ['condition_group' => 1, 'parameter_name' => 'category_code', 'operator' => '==', 'comparison_value' => 'cooling'],
                ['condition_group' => 1, 'parameter_name' => 'daily_hours', 'operator' => '>=', 'comparison_value' => '6'],
            ],
        ]))->assertRedirect();

        $rule->refresh();
        $this->assertSame('AC menyala lama', $rule->title);
        $this->assertSame('6', $rule->conditions->last()->comparison_value);
    }

    public function test_admin_can_toggle_a_rule(): void
    {
        $rule = ExpertRule::where('rule_code', 'R-TV-01')->firstOrFail();

        $this->actingAs($this->admin)->patch(route('dashboard.rules.toggle', $rule))->assertRedirect();
        $this->assertFalse($rule->fresh()->is_active);

        $this->patch(route('dashboard.rules.toggle', $rule));
        $this->assertTrue($rule->fresh()->is_active);
    }

    public function test_deleting_a_used_rule_deactivates_it_and_an_unused_rule_is_deleted(): void
    {
        $this->actingAs($this->household->user)->get(route('analysis.index'));
        $used = ExpertRule::findOrFail(RecommendationHistory::firstOrFail()->rule_id);
        $unused = ExpertRule::whereDoesntHave('history')->firstOrFail();

        $this->actingAs($this->admin)->delete(route('dashboard.rules.destroy', $used))
            ->assertSessionHas('status', fn (string $message): bool => str_contains($message, 'dinonaktifkan'));
        $this->assertFalse($used->fresh()->is_active);

        $this->delete(route('dashboard.rules.destroy', $unused))->assertRedirect(route('dashboard.rules'));
        $this->assertModelMissing($unused);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'rule_code' => 'R-TEST-01',
            'title' => 'Aturan uji',
            'description' => 'Aturan untuk pengujian.',
            'category' => 'Kitchen',
            'scope' => 'appliance',
            'severity' => 'medium',
            'priority' => 90,
            'saving_percent' => 12.5,
            'is_active' => '1',
            'produces_recommendation' => '1',
            'recommendation_template' => ':appliance_name perlu dihemat.',
            'actionable_steps' => "1. Kurangi pemakaian.\n2. Matikan saat tidak dipakai.",
            'conclusion_fact' => '',
            'conclusion_value' => '',
            'conditions' => [
                ['condition_group' => 1, 'parameter_name' => 'category_code', 'operator' => '==', 'comparison_value' => 'kitchen'],
            ],
        ], $overrides);
    }
}
