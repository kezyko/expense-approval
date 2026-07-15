<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case WaitingSpv = 'waiting_spv';
    case WaitingManager = 'waiting_manager';
    case WaitingDirector = 'waiting_director';
    case WaitingFinance = 'waiting_finance';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::WaitingSpv => 'Waiting SPV Approval',
            self::WaitingManager => 'Waiting Manager Approval',
            self::WaitingDirector => 'Waiting Director Approval',
            self::WaitingFinance => 'Waiting Finance',
            self::Paid => 'Paid',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-secondary',
            self::Submitted => 'bg-info text-dark',
            self::WaitingSpv => 'bg-primary',
            self::WaitingManager => 'bg-primary',
            self::WaitingDirector => 'bg-primary',
            self::WaitingFinance => 'bg-warning text-dark',
            self::Paid => 'bg-success',
            self::Rejected => 'bg-danger',
        };
    }
}
