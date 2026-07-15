<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    protected $fillable = [
        'category_id',
        'amount',
        'used_amount',
        'period_year',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'used_amount' => 'decimal:2',
            'period_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function remaining(): float
    {
        return (float) $this->amount - (float) $this->used_amount;
    }

    public function isSufficient(float $amount): bool
    {
        return $this->remaining() >= $amount;
    }
}
