<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesHouseholdContext;
use App\Models\CalculationPeriod;
use App\Services\Calculation\PeriodSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Riwayat: read-only snapshot of one saved period, opened from the Laporan page.
 */
class HistoryController extends Controller
{
    use ResolvesHouseholdContext;

    public function show(Request $request, CalculationPeriod $period): View
    {
        Gate::authorize('view', $period->household);

        $request->query->set('household_id', (string) $period->household_id);
        $context = $this->householdContext($request);
        $period->load(['items.appliance.category', 'recommendations', 'actualMeterReadings', 'household.tariff']);

        return view('history.show', $context + [
            'period' => $period,
            'periodSummary' => new PeriodSummary($period, $period->household),
        ]);
    }
}
