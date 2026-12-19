<?php

namespace App\Http\Requests;

use App\Models\ExpertRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the administrator's IF–THEN rule form (knowledge base editor).
 */
class ExpertRuleRequest extends FormRequest
{
    public const OPERATORS = ['>', '>=', '<', '<=', '==', '!=', 'IN', 'CONTAINS'];

    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Drop condition rows the admin left completely empty, and normalise checkboxes.
        $conditions = collect($this->input('conditions', []))
            ->filter(fn ($row): bool => is_array($row) && (filled($row['parameter_name'] ?? null) || filled($row['comparison_value'] ?? null)))
            ->map(fn (array $row): array => [
                'condition_group' => (int) ($row['condition_group'] ?? 1) ?: 1,
                'parameter_name' => trim((string) ($row['parameter_name'] ?? '')),
                'operator' => (string) ($row['operator'] ?? ''),
                'comparison_value' => trim((string) ($row['comparison_value'] ?? '')),
            ])
            ->values()
            ->all();

        $this->merge([
            'rule_code' => strtoupper(trim((string) $this->input('rule_code'))),
            'conditions' => $conditions,
            'produces_recommendation' => $this->boolean('produces_recommendation'),
            'is_active' => $this->boolean('is_active'),
            'conclusion_fact' => filled($this->input('conclusion_fact')) ? trim((string) $this->input('conclusion_fact')) : null,
            'conclusion_value' => filled($this->input('conclusion_value')) ? trim((string) $this->input('conclusion_value')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rule = $this->route('rule');

        return [
            'rule_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', Rule::unique('expert_rules', 'rule_code')->ignore($rule?->id)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:50'],
            'scope' => ['required', Rule::in([ExpertRule::SCOPE_HOUSEHOLD, ExpertRule::SCOPE_APPLIANCE])],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'priority' => ['required', 'integer', 'min:1', 'max:1000'],
            'saving_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
            'produces_recommendation' => ['boolean'],
            'recommendation_template' => ['nullable', 'required_if:produces_recommendation,true', 'string', 'max:2000'],
            'actionable_steps' => ['nullable', 'required_if:produces_recommendation,true', 'string', 'max:2000'],
            'conclusion_fact' => ['nullable', 'required_if:produces_recommendation,false', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'conclusion_value' => ['nullable', 'string', 'max:100'],
            'conditions' => ['required', 'array', 'min:1', 'max:30'],
            'conditions.*.condition_group' => ['required', 'integer', 'min:1', 'max:50'],
            'conditions.*.parameter_name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/'],
            'conditions.*.operator' => ['required', Rule::in(self::OPERATORS)],
            'conditions.*.comparison_value' => ['required', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('conditions', []) as $i => $condition) {
                    $numeric = in_array($condition['operator'] ?? '', ['>', '>=', '<', '<='], true);
                    if ($numeric && filled($condition['comparison_value'] ?? null) && ! is_numeric($condition['comparison_value'])) {
                        $validator->errors()->add("conditions.$i.comparison_value", 'Operator '.$condition['operator'].' memerlukan nilai pembanding berupa angka (contoh: 8 atau 0.85).');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rule_code.regex' => 'Kode aturan hanya boleh berisi huruf besar, angka, dan tanda hubung (contoh: R-TV-01).',
            'conclusion_fact.regex' => 'Nama fakta harus huruf kecil dengan garis bawah (contoh: is_heavy_consumer).',
            'conditions.*.parameter_name.regex' => 'Nama parameter harus huruf kecil dengan garis bawah (contoh: daily_hours).',
            'recommendation_template.required_if' => 'Teks rekomendasi wajib diisi jika aturan menghasilkan rekomendasi.',
            'actionable_steps.required_if' => 'Langkah tindakan wajib diisi jika aturan menghasilkan rekomendasi.',
            'conclusion_fact.required_if' => 'Aturan yang tidak menghasilkan rekomendasi wajib menyimpulkan sebuah fakta.',
            'conditions.required' => 'Isi minimal satu kondisi JIKA.',
            'conditions.min' => 'Isi minimal satu kondisi JIKA.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'conditions.*.parameter_name' => 'parameter',
            'conditions.*.operator' => 'operator',
            'conditions.*.comparison_value' => 'nilai pembanding',
            'conditions.*.condition_group' => 'kelompok',
            'saving_percent' => 'estimasi penghematan',
        ];
    }
}
