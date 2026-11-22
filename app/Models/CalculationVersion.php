<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationVersion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'snapshot_json' => 'array',
            'total_actual_m2' => 'decimal:3',
            'total_billing_m2' => 'decimal:3',
            'total_hours' => 'decimal:2',
            'subtotal_material' => 'decimal:2',
            'subtotal_labor' => 'decimal:2',
            'subtotal_travel_equipment' => 'decimal:2',
            'margin_amount' => 'decimal:2',
            'total_excl_vat' => 'decimal:2',
            'vat_9_amount' => 'decimal:2',
            'vat_21_amount' => 'decimal:2',
            'total_incl_vat' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
