<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutionLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'hours' => 'decimal:2',
            'material_cost' => 'decimal:2',
            'extra_work_amount' => 'decimal:2',
        ];
    }

    public const TYPES = [
        'uren' => 'Urenregistratie',
        'materiaal' => 'Verbruikt materiaal',
        'meerwerk' => 'Meerwerk',
        'afwijking' => 'Afwijking / Schade',
        'foto' => 'Uitvoeringsfoto',
        'gereedmelding' => 'Gereedmelding klant',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
