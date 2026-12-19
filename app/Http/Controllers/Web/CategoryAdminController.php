<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ApplianceCategory;
use App\Models\RuleCondition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Administrator: appliance categories. Their codes are the values expert rules test with category_code.
 */
class CategoryAdminController extends Controller
{
    public function index(): View
    {
        $categories = ApplianceCategory::withCount('appliances')->orderBy('name')->get();

        return view('admin.categories', [
            'categories' => $categories,
            'ruleUsage' => $categories->mapWithKeys(fn (ApplianceCategory $category): array => [
                $category->code => $this->rulesUsing($category->code),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = ApplianceCategory::create($this->validated($request));

        return redirect()->route('admin.categories.index')->with('status', "Kategori {$category->name} ditambahkan.");
    }

    public function update(Request $request, ApplianceCategory $category): RedirectResponse
    {
        $validated = $this->validated($request, $category);

        if ($validated['code'] !== $category->code) {
            $usedByAppliances = $category->appliances()->exists();
            $usedByRules = $this->rulesUsing($category->code);

            if ($usedByAppliances || $usedByRules !== []) {
                throw ValidationException::withMessages([
                    'code' => 'Kode kategori tidak bisa diubah karena sudah dipakai'
                        .($usedByAppliances ? ' oleh peralatan' : '')
                        .($usedByAppliances && $usedByRules ? ' dan' : '')
                        .($usedByRules ? ' oleh aturan '.implode(', ', $usedByRules) : '')
                        .'. Ubah nama tampilannya saja.',
                ]);
            }
        }

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('status', "Kategori {$category->name} disimpan.");
    }

    public function destroy(ApplianceCategory $category): RedirectResponse
    {
        $appliances = $category->appliances()->count();

        if ($appliances > 0) {
            return redirect()->route('admin.categories.index')->with('error',
                "Kategori {$category->name} masih dipakai {$appliances} peralatan, jadi tidak bisa dihapus. Pindahkan dulu peralatan tersebut ke kategori lain.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', "Kategori {$name} dihapus.");
    }

    /**
     * Rule codes whose conditions test this category code.
     *
     * @return list<string>
     */
    protected function rulesUsing(string $code): array
    {
        return RuleCondition::with('rule:id,rule_code')
            ->where('parameter_name', 'category_code')
            ->get()
            ->filter(fn (RuleCondition $condition): bool => in_array(
                strtolower($code),
                array_map(fn (string $value): string => strtolower(trim($value)), explode(',', (string) $condition->comparison_value)),
                true
            ))
            ->map(fn (RuleCondition $condition): ?string => $condition->rule?->rule_code)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?ApplianceCategory $category = null): array
    {
        $request->merge(['code' => strtolower(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('appliance_categories', 'code')->ignore($category?->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'code.regex' => 'Kode kategori harus huruf kecil dengan garis bawah (contoh: water_pump).',
        ], [
            'code' => 'kode kategori',
            'name' => 'nama kategori',
            'description' => 'deskripsi',
        ]);
    }
}
