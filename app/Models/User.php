<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'skills',
        'hourly_cost_rate',
        'is_available',
        'avatar_initials',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'skills' => 'array',
            'hourly_cost_rate' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public const ROLES = [
        'directie' => 'Directie / Beheerder',
        'calculator' => 'Calculator / Opnemer',
        'werkvoorbereider' => 'Werkvoorbereider / Inkoper',
        'planner' => 'Personeelsplanner',
        'monteur' => 'Glaszetter / Uitvoering',
    ];

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function canManagePrices(): bool
    {
        return in_array($this->role, ['directie', 'calculator'], true);
    }

    public function canReleaseOrders(): bool
    {
        return in_array($this->role, ['directie', 'werkvoorbereider'], true);
    }

    public function canPlan(): bool
    {
        return in_array($this->role, ['directie', 'planner', 'werkvoorbereider'], true);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    public function executionLogs(): HasMany
    {
        return $this->hasMany(ExecutionLog::class);
    }
}
