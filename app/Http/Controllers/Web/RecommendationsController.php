<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\ResolvesHouseholdContext;
use App\Models\RecommendationHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Follow-up status of recommendations. The list itself is part of the Analisis & Rekomendasi page.
 */
class RecommendationsController extends Controller
{
    use ResolvesHouseholdContext;

    /**
     * Let the user record what they did with a recommendation (planned, done, dismissed, reopened).
     * The status is kept when the same period is analysed again.
     */
    public function updateStatus(Request $request, RecommendationHistory $recommendation): RedirectResponse
    {
        Gate::authorize('update', $recommendation->calculationPeriod->household);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(RecommendationHistory::STATUS_LABELS))],
        ]);

        $recommendation->update([
            'status' => $validated['status'],
            'status_changed_at' => now(),
        ]);

        $messages = [
            RecommendationHistory::STATUS_IMPLEMENTED => "\"{$recommendation->title}\" ditandai sudah dijalankan.",
            RecommendationHistory::STATUS_ACKNOWLEDGED => "\"{$recommendation->title}\" masuk rencana.",
            RecommendationHistory::STATUS_DISMISSED => "\"{$recommendation->title}\" diabaikan.",
            RecommendationHistory::STATUS_ACTIVE => "\"{$recommendation->title}\" dibuka kembali.",
        ];

        return $this->backWithStatus($messages[$validated['status']], 'analysis.index', 'rec-'.$recommendation->id);
    }
}
