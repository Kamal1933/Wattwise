<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesHouseholdContext;
use App\Models\Household;
use App\Models\TariffRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administrator: PLN tariff classes (power limit and price per kWh).
 */
class TariffAdminController extends Controller
{
    use ResolvesHouseholdContext;

    public function index(): View
    {
        return view('admin.tariffs', [
            'tariffs' => TariffRate::withCount('households')->orderBy('power_limit_va')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tariff = TariffRate::create($this->validated($request));

        return redirect()->route('admin.tariffs.index')->with('status', "Tarif {$tariff->code} ditambahkan.");
    }

    public function update(Request $request, TariffRate $tariff): RedirectResponse
    {
        $validated = $this->validated($request, $tariff);

        $pricingChanged = (float) $validated['rate_per_kwh'] !== (float) $tariff->rate_per_kwh
            || (float) $validated['base_fee'] !== (float) $tariff->base_fee
            || (float) $validated['power_limit_va'] !== (float) $tariff->power_limit_va;

        $tariff->update($validated);

        $message = "Tarif {$tariff->code} disimpan.";

        if ($pricingChanged) {
            // Recalculate this month for every household on this tariff so bills and
            // recommendations use the new price immediately.
            $refreshed = Household::where('tariff_id', $tariff->id)
                ->whereHas('appliances', fn ($query) => $query->where('is_active', true))
                ->get()
                ->each(fn (Household $household) => $this->refreshAnalysis($household))
                ->count();

            if ($refreshed > 0) {
                $message .= " Analisis bulan ini untuk {$refreshed} rumah tangga sudah dihitung ulang dengan tarif baru.";
            }
        }

        return redirect()->route('admin.tariffs.index')->with('status', $message);
    }

    public function destroy(TariffRate $tariff): RedirectResponse
    {
        $used = $tariff->households()->count();

        if ($used > 0) {
            $tariff->update(['is_active' => false]);

            return redirect()->route('admin.tariffs.index')->with('status',
                "Tarif {$tariff->code} masih dipakai {$used} rumah tangga, jadi tidak dihapus melainkan dinonaktifkan. Tarif nonaktif tidak bisa dipilih untuk rumah tangga baru.");
        }

        $code = $tariff->code;
        $tariff->delete();

        return redirect()->route('admin.tariffs.index')->with('status', "Tarif {$code} dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?TariffRate $tariff = null): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('tariff_rates', 'code')->ignore($tariff?->id)],
            'name' => ['required', 'string', 'max:150'],
            'power_limit_va' => ['required', 'numeric', 'min:100', 'max:200000'],
            'rate_per_kwh' => ['required', 'numeric', 'min:1', 'max:100000'],
            'base_fee' => ['nullable', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['boolean'],
        ], [], [
            'code' => 'kode tarif',
            'name' => 'nama tarif',
            'power_limit_va' => 'batas daya (VA)',
            'rate_per_kwh' => 'harga per kWh',
            'base_fee' => 'biaya beban',
            'valid_from' => 'berlaku mulai',
            'valid_to' => 'berlaku sampai',
        ]);

        $validated['base_fee'] = (float) ($validated['base_fee'] ?? 0);

        return $validated;
    }
}
