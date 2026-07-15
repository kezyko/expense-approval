<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Submission extends Model
{
    protected $fillable = [
        'number',
        'user_id',
        'category_id',
        'submission_date',
        'amount',
        'description',
        'attachment_path',
        'attachment_original_name',
        'status',
        'submitted_at',
        'rejected_at',
        'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'submission_date' => 'date',
            'amount' => 'decimal:2',
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->orderBy('acted_at');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function isDraft(): bool
    {
        return $this->status === SubmissionStatus::Draft;
    }

    public function isEditable(): bool
    {
        return $this->status === SubmissionStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? (string) $this->status;
    }

    public function statusBadgeClass(): string
    {
        return $this->status?->badgeClass() ?? 'bg-secondary';
    }
}
