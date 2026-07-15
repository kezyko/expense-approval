<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_po_product',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_po_product' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function activeBudget(): HasOne
    {
        return $this->hasOne(Budget::class)
            ->where('is_active', true)
            ->where('period_year', now()->year)
            ->latestOfMany();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
