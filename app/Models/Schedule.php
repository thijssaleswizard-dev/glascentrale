<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
            'estimated_hours' => 'decimal:2',
            'crew_user_ids' => 'array',
            'resource_ids' => 'array',
            'material_ready_checked' => 'boolean',
        ];
    }

    public const STATUSES = [
        'voorlopig' => ['label' => 'Voorlopig (wacht op materiaal)', 'color' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'definitief' => ['label' => 'Definitief ingepland', 'color' => 'bg-gcn-green-soft text-gcn-green-darker border-gcn-green-border'],
        'in_uitvoering' => ['label' => 'In uitvoering', 'color' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'afgerond' => ['label' => 'Afgerond', 'color' => 'bg-gcn-slate text-white border-gcn-slate'],
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function planner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'planned_by');
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? ['label' => $this->status, 'color' => 'bg-slate-100 text-slate-700'];
    }
}
