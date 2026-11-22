<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
        ];
    }

    public const TYPES = [
        'particulier' => 'Particulier',
        'zakelijk' => 'Zakelijk / Utiliteit',
        'vve' => 'VvE',
        'woningcorporatie' => 'Woningcorporatie',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->customer_type] ?? $this->customer_type;
    }
}
