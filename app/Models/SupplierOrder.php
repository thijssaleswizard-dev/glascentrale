<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierOrder extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'requested_delivery_date' => 'date',
            'confirmed_delivery_date' => 'date',
            'released_at' => 'datetime',
            'total_excl_vat' => 'decimal:2',
            'items_json' => 'array',
        ];
    }

    public const STATUSES = [
        'voorstel' => ['label' => 'Bestelvoorstel (concept)', 'color' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'vrijgegeven' => ['label' => 'Vrijgegeven / Besteld', 'color' => 'bg-purple-50 text-purple-800 border-purple-200'],
        'bevestigd' => ['label' => 'Bevestigd door leverancier', 'color' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'gedeeltelijk_geleverd' => ['label' => 'Gedeeltelijk geleverd', 'color' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'compleet' => ['label' => 'Compleet geleverd', 'color' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'gereed_voor_uitvoering' => ['label' => 'Gereed voor uitvoering', 'color' => 'bg-gcn-green-soft text-gcn-green-darker border-gcn-green-border'],
        'afwijking' => ['label' => 'Afwijking gemeld', 'color' => 'bg-red-50 text-red-700 border-red-200'],
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function aiExtractions(): HasMany
    {
        return $this->hasMany(AiExtraction::class, 'supplier_order_id')->orderByDesc('created_at');
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? ['label' => $this->status, 'color' => 'bg-slate-100 text-slate-700'];
    }
}
