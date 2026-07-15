<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const STAFF = 'staff';
    public const SPV = 'spv';
    public const MANAGER = 'manager';
    public const DIRECTOR = 'director';
    public const FINANCE = 'finance';

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
