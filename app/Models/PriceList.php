<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceList extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'is_active' => 'boolean',
            'labor_hourly_rate' => 'decimal:2',
            'travel_km_rate' => 'decimal:2',
            'callout_fee' => 'decimal:2',
            'default_margin_pct' => 'decimal:2',
            'min_billing_area_m2' => 'decimal:3',
            'rates_json' => 'array',
            'vat_rules_json' => 'array',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function calculationVersions(): HasMany
    {
        return $this->hasMany(CalculationVersion::class);
    }

    public static function current(): self
    {
        return self::query()
            ->where('is_active', true)
            ->orderByDesc('effective_from')
            ->firstOrFail();
    }
}
