<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectElement extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'measurement_confirmed_at' => 'datetime',
            'requires_reconfirmation' => 'boolean',
            'safety_glass_required' => 'boolean',
            'ai_confirmed' => 'boolean',
            'actual_area_m2' => 'decimal:3',
            'billing_area_m2' => 'decimal:3',
            'material_cost' => 'decimal:2',
            'labor_hours' => 'decimal:2',
            'labor_cost' => 'decimal:2',
            'line_total_excl_vat' => 'decimal:2',
        ];
    }

    public const MEASUREMENT_STATUSES = [
        'indicatief_foto' => ['label' => 'Indicatieve fotomaat', 'color' => 'bg-amber-50 text-amber-800 border-amber-300'],
        'calculatiemaat' => ['label' => 'Calculatiemaat', 'color' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'bestelmaat_gecontroleerd' => ['label' => 'Bestelmaat gecontroleerd', 'color' => 'bg-gcn-green-soft text-gcn-green-darker border-gcn-green-border'],
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function measurementStatusMeta(): array
    {
        return self::MEASUREMENT_STATUSES[$this->measurement_status] ?? ['label' => $this->measurement_status, 'color' => 'bg-slate-100 text-slate-700'];
    }

    public function effectiveWidthMm(): int
    {
        return (int) ($this->order_width_mm ?: $this->width_mm);
    }

    public function effectiveHeightMm(): int
    {
        return (int) ($this->order_height_mm ?: $this->height_mm);
    }

    public function canBeOrdered(): bool
    {
        return $this->measurement_status === 'bestelmaat_gecontroleerd'
            && ! $this->requires_reconfirmation
            && $this->ai_confirmed
            && $this->order_width_mm > 0
            && $this->order_height_mm > 0;
    }
}
