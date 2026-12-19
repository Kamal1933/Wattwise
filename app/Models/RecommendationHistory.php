<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecommendationHistory extends Model
{
    use HasFactory;

    protected $table = 'recommendation_history';

    protected $fillable = [
        'calculation_period_id',
        'rule_id',
        'rule_code',
        'context_key',
        'title',
        'severity',
        'explanation_evidence',
        'recommendation_text',
        'actionable_steps',
        'estimated_kwh_saving',
        'estimated_cost_saving',
        'status',
        'status_changed_at',
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_IMPLEMENTED = 'implemented';

    public const STATUS_DISMISSED = 'dismissed';

    /**
     * Status => label shown to users.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'Belum ditindaklanjuti',
        self::STATUS_ACKNOWLEDGED => 'Direncanakan',
        self::STATUS_IMPLEMENTED => 'Sudah dijalankan',
        self::STATUS_DISMISSED => 'Diabaikan',
    ];

    protected function casts(): array
    {
        return [
            'estimated_kwh_saving' => 'decimal:2',
            'estimated_cost_saving' => 'decimal:2',
            'status_changed_at' => 'datetime',
        ];
    }

    public function calculationPeriod(): BelongsTo
    {
        return $this->belongsTo(CalculationPeriod::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ExpertRule::class);
    }

    /**
     * Still waiting for the user: not yet implemented or dismissed.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_ACKNOWLEDGED], true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? self::STATUS_LABELS[self::STATUS_ACTIVE];
    }
}
