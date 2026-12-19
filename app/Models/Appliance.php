<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Appliance extends Model
{
    use HasFactory;

    protected $fillable = [
        'household_id',
        'category_id',
        'name',
        'photo_path',
        'power_watt',
        'quantity',
        'daily_hours',
        'days_per_month',
        'usage_factor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'power_watt' => 'decimal:2',
            'quantity' => 'integer',
            'daily_hours' => 'decimal:2',
            'days_per_month' => 'integer',
            'usage_factor' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Usage factor per category code. Users no longer enter this value (it is not in the
     * form validation, so it cannot be mass-assigned from a request); the system
     * applies it so that "hours switched on" stays a simple, literal input.
     * A fridge is plugged in 24 hours but its compressor only runs about half the time.
     *
     * @var array<string, float>
     */
    public const USAGE_FACTOR_BY_CATEGORY = [
        'refrigeration' => 0.5,
    ];

    public static function defaultUsageFactorFor(?string $categoryCode): float
    {
        return self::USAGE_FACTOR_BY_CATEGORY[$categoryCode] ?? 1.0;
    }

    protected static function booted(): void
    {
        static::saving(function (Appliance $appliance): void {
            // Existing values are kept; only new appliances without a factor, or a
            // change of category, get the system default.
            $needsDefault = $appliance->usage_factor === null
                || ($appliance->exists && $appliance->isDirty('category_id'));

            if ($needsDefault) {
                $code = ApplianceCategory::whereKey($appliance->category_id)->value('code');
                $appliance->usage_factor = self::defaultUsageFactorFor($code);
            }
        });
    }

    /**
     * Public URL of the uploaded photo, or null when the appliance has none.
     * Built from the current host (not APP_URL) so it also works on Laragon's *.test domains.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }

    /**
     * Remove the stored photo file, if any.
     */
    public function deletePhoto(): void
    {
        if ($this->photo_path) {
            Storage::disk('public')->delete($this->photo_path);
        }
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ApplianceCategory::class, 'category_id');
    }

    public function calculationItems(): HasMany
    {
        return $this->hasMany(CalculationItem::class);
    }
}
