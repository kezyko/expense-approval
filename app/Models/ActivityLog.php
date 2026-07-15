<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'submission_id',
        'action',
        'description',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public static function record(
        string $action,
        string $description,
        ?int $userId = null,
        ?int $submissionId = null,
        ?array $meta = null
    ): self {
        return static::create([
            'user_id' => $userId,
            'submission_id' => $submissionId,
            'action' => $action,
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}
