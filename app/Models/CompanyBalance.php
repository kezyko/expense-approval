<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyBalance extends Model
{
    protected $fillable = [
        'amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['amount' => 0, 'description' => 'Saldo Kas Perusahaan']
        );
    }

    public function isSufficient(float $amount): bool
    {
        return (float) $this->amount >= $amount;
    }
}
