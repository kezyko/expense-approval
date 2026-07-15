<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function hasRole(string|array $roles): bool
    {
        if (! $this->role) {
            return false;
        }

        $roles = (array) $roles;

        return in_array($this->role->slug, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STAFF);
    }

    public function isSpv(): bool
    {
        return $this->hasRole(Role::SPV);
    }

    public function isManager(): bool
    {
        return $this->hasRole(Role::MANAGER);
    }

    public function isDirector(): bool
    {
        return $this->hasRole(Role::DIRECTOR);
    }

    public function isFinance(): bool
    {
        return $this->hasRole(Role::FINANCE);
    }

    public function isApprover(): bool
    {
        return $this->hasRole([Role::SPV, Role::MANAGER, Role::DIRECTOR]);
    }

    public function roleSlug(): ?string
    {
        return $this->role?->slug;
    }

    public function roleName(): string
    {
        return $this->role?->name ?? 'No Role';
    }
}
