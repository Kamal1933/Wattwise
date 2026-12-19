<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpertRuleRequest;
use App\Models\ApplianceCategory;
use App\Models\ExpertRule;
use App\Models\RuleCondition;
use App\Services\ExpertSystem\ExplanationGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RuleController extends Controller
{
    public function __construct(
        protected ExplanationGenerator $explanationGenerator
    ) {}

    /**
     * Show the expert system knowledge base as readable IF–THEN rules (administrators only).
     */
    public function index(Request $request): View
    {
        $rules = ExpertRule::with('conditions')
            ->withCount('history')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        $valueLabels = ApplianceCategory::pluck('name', 'code')->all() + ['true' => 'ya', 'false' => 'tidak'];
        $producersByFact = $rules
            ->filter(fn (ExpertRule $rule): bool => filled($rule->conclusion_fact))
            ->groupBy('conclusion_fact')
            ->map(fn (Collection $producers): array => $producers->pluck('rule_code')->all());

        $describedRules = $rules->map(fn (ExpertRule $rule): array => $this->describeRule($rule, $valueLabels, $producersByFact, $rules));

        return view('rules.index', [
            'rules' => $describedRules,
            'chains' => $describedRules->flatMap(fn (array $rule): array => array_map(
                fn (array $use): array => ['from' => $use['rule_code'], 'fact' => $use['fact'], 'fact_label' => $use['fact_label'], 'to' => $rule['code']],
                $rule['uses_facts']
            ))->values(),
            'stats' => [
                'total' => $rules->count(),
                'active' => $rules->where('is_active', true)->count(),
                'fact_only' => $rules->where('produces_recommendation', false)->count(),
                'household' => $rules->where('scope', ExpertRule::SCOPE_HOUSEHOLD)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $nextPriority = (int) ExpertRule::max('priority') + 10;

        return view('rules.form', $this->formData(new ExpertRule([
            'scope' => ExpertRule::SCOPE_APPLIANCE,
            'severity' => 'medium',
            'priority' => min(1000, $nextPriority ?: 10),
            'is_active' => true,
            'produces_recommendation' => true,
        ])));
    }

    public function store(ExpertRuleRequest $request): RedirectResponse
    {
        $rule = $this->save(new ExpertRule, $request->validated());

        return redirect()->to(route('dashboard.rules').'#'.$rule->rule_code)
            ->with('status', "Aturan {$rule->rule_code} ditambahkan. Aturan ini dipakai pada analisis berikutnya.");
    }

    public function edit(ExpertRule $rule): View
    {
        return view('rules.form', $this->formData($rule->load('conditions')));
    }

    public function update(ExpertRuleRequest $request, ExpertRule $rule): RedirectResponse
    {
        $rule = $this->save($rule, $request->validated());

        return redirect()->to(route('dashboard.rules').'#'.$rule->rule_code)
            ->with('status', "Aturan {$rule->rule_code} disimpan. Perubahan berlaku pada analisis berikutnya.");
    }

    public function toggle(ExpertRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return redirect()->to(route('dashboard.rules').'#'.$rule->rule_code)
            ->with('status', "Aturan {$rule->rule_code} ".($rule->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(ExpertRule $rule): RedirectResponse
    {
        $code = $rule->rule_code;
        $usage = $rule->deleteOrDeactivate();

        $message = $usage > 0
            ? "Aturan {$code} sudah dipakai pada {$usage} rekomendasi di riwayat analisis, jadi tidak dihapus melainkan dinonaktifkan agar riwayat tetap utuh."
            : "Aturan {$code} dihapus.";

        return redirect()->route('dashboard.rules')->with('status', $message);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function save(ExpertRule $rule, array $validated): ExpertRule
    {
        return DB::transaction(function () use ($rule, $validated): ExpertRule {
            $conditions = $validated['conditions'];
            unset($validated['conditions']);

            if (! $validated['produces_recommendation']) {
                $validated['recommendation_template'] = null;
                $validated['actionable_steps'] = null;
            }

            $rule->fill($validated)->save();
            $rule->conditions()->delete();
            foreach ($conditions as $condition) {
                $rule->conditions()->create($condition);
            }

            return $rule->fresh('conditions');
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(ExpertRule $rule): array
    {
        $derivedFacts = ExpertRule::whereNotNull('conclusion_fact')->distinct()->pluck('conclusion_fact')->all();
        $parameters = collect(ExplanationGenerator::FACT_LABELS)
            ->map(fn (array $meta, string $key): array => ['key' => $key, 'label' => $meta['label'].(isset($meta['unit']) ? " ({$meta['unit']})" : '')])
            ->merge(collect($derivedFacts)->reject(fn (string $fact): bool => isset(ExplanationGenerator::FACT_LABELS[$fact]))
                ->map(fn (string $fact): array => ['key' => $fact, 'label' => 'fakta turunan']))
            ->values();

        $categories = ApplianceCategory::orderBy('name')->get(['code', 'name']);

        $conditions = old('conditions') ?? $rule->conditions->map(fn (RuleCondition $condition): array => $condition->only([
            'condition_group', 'parameter_name', 'operator', 'comparison_value',
        ]))->all();

        return [
            'rule' => $rule,
            'conditions' => $conditions ?: [['condition_group' => 1, 'parameter_name' => '', 'operator' => '>=', 'comparison_value' => '']],
            'parameters' => $parameters,
            'valueSuggestions' => $categories->pluck('code')->merge(['true', 'false'])->all(),
            'categories' => $categories,
            'ruleCategories' => ExpertRule::distinct()->orderBy('category')->pluck('category')->all(),
            'operators' => [
                '>=' => '≥ (minimal)', '>' => '> (lebih dari)', '<=' => '≤ (maksimal)', '<' => '< (kurang dari)',
                '==' => '= (sama dengan)', '!=' => '≠ (tidak sama dengan)', 'IN' => 'salah satu dari (pisahkan koma)', 'CONTAINS' => 'mengandung teks',
            ],
        ];
    }

    /**
     * @param  array<string, string>  $valueLabels
     * @param  Collection<string, list<string>>  $producersByFact
     * @param  Collection<int, ExpertRule>  $allRules
     * @return array<string, mixed>
     */
    protected function describeRule(ExpertRule $rule, array $valueLabels, Collection $producersByFact, Collection $allRules): array
    {
        $groups = $rule->conditions
            ->groupBy(fn (RuleCondition $condition): int => (int) ($condition->condition_group ?? 1))
            ->sortKeys()
            ->values()
            ->map(fn (Collection $conditions): array => [
                'readable' => $conditions->map(fn (RuleCondition $condition): string => $this->explanationGenerator->describeCondition($condition, $valueLabels))->all(),
                'technical' => $conditions->map(fn (RuleCondition $condition): string => "{$condition->parameter_name} {$condition->operator} {$condition->comparison_value}")->all(),
            ]);

        $usesFacts = $rule->conditions
            ->filter(fn (RuleCondition $condition): bool => $producersByFact->has($condition->parameter_name))
            ->flatMap(fn (RuleCondition $condition): array => array_map(fn (string $producer): array => [
                'rule_code' => $producer,
                'fact' => $condition->parameter_name,
                'fact_label' => $this->explanationGenerator->labelFor($condition->parameter_name),
            ], $producersByFact[$condition->parameter_name]))
            ->unique(fn (array $use): string => $use['rule_code'].$use['fact'])
            ->values()
            ->all();

        $usedBy = $rule->conclusion_fact
            ? $allRules
                ->filter(fn (ExpertRule $other): bool => $other->conditions->contains('parameter_name', $rule->conclusion_fact))
                ->pluck('rule_code')
                ->all()
            : [];

        $technicalIf = $groups->map(fn (array $group): string => '('.implode(' AND ', $group['technical']).')')->implode(' OR ');
        $technicalThen = collect([
            $rule->conclusion_fact ? "{$rule->conclusion_fact} = {$rule->assertedValue()}" : null,
            $rule->produces_recommendation ? "rekomendasi({$rule->rule_code})" : null,
        ])->filter()->implode(' AND ');

        return [
            'code' => $rule->rule_code,
            'title' => $rule->title,
            'description' => $rule->description,
            'category' => $rule->category,
            'scope' => $rule->scope,
            'severity' => $rule->severity,
            'id' => $rule->id,
            'priority' => $rule->priority,
            'saving_percent' => $rule->saving_percent,
            'used_count' => $rule->history_count ?? 0,
            'is_active' => $rule->is_active,
            'produces_recommendation' => $rule->produces_recommendation,
            'groups' => $groups->all(),
            'conclusion' => $rule->conclusion_fact ? [
                'label' => $this->explanationGenerator->labelFor($rule->conclusion_fact),
                'fact' => $rule->conclusion_fact,
                'value' => $this->explanationGenerator->formatFact($rule->conclusion_fact, $rule->assertedValue()),
            ] : null,
            'uses_facts' => $usesFacts,
            'used_by' => $usedBy,
            'technical' => "IF {$technicalIf} THEN {$technicalThen}",
        ];
    }
}
