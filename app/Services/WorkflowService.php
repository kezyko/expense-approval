<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Budget;
use App\Models\CompanyBalance;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class WorkflowService
{
    public const THRESHOLD_SPV_ONLY = 5_000_000;
    public const THRESHOLD_DIRECTOR = 10_000_000;

    /**
     * Generate sequential daily submission number: PGJ-YYYYMMDD-XXXX
     */
    public function generateNumber(): string
    {
        $prefix = 'PGJ-'.now()->format('Ymd').'-';

        $last = Submission::query()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $seq = 1;
        if ($last) {
            $seq = (int) substr($last, -4) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Determine initial status after staff submits.
     */
    public function determineInitialStatus(Submission $submission): SubmissionStatus
    {
        $submission->loadMissing('category');

        // PO Produk goes directly to Director
        if ($submission->category->is_po_product) {
            return SubmissionStatus::WaitingDirector;
        }

        // Non-PO always starts at SPV
        return SubmissionStatus::WaitingSpv;
    }

    /**
     * Next status after an approver approves.
     */
    public function determineNextStatus(Submission $submission, string $approverRole): SubmissionStatus
    {
        $submission->loadMissing('category');
        $amount = (float) $submission->amount;
        $isPo = (bool) $submission->category->is_po_product;

        return match ($approverRole) {
            Role::SPV => $this->nextAfterSpv($amount, $isPo),
            Role::MANAGER => $this->nextAfterManager($amount, $isPo),
            Role::DIRECTOR => SubmissionStatus::WaitingFinance,
            default => throw new InvalidArgumentException("Unknown approver role: {$approverRole}"),
        };
    }

    private function nextAfterSpv(float $amount, bool $isPo): SubmissionStatus
    {
        // PO should not land on SPV, but guard anyway
        if ($isPo) {
            return SubmissionStatus::WaitingDirector;
        }

        // ≤ 5jt: SPV is final approver → Finance
        if ($amount <= self::THRESHOLD_SPV_ONLY) {
            return SubmissionStatus::WaitingFinance;
        }

        // > 5jt: go to Manager
        return SubmissionStatus::WaitingManager;
    }

    private function nextAfterManager(float $amount, bool $isPo): SubmissionStatus
    {
        // > 10jt: need Director
        if ($amount > self::THRESHOLD_DIRECTOR) {
            return SubmissionStatus::WaitingDirector;
        }

        return SubmissionStatus::WaitingFinance;
    }

    /**
     * Expected role that may act on current submission status.
     */
    public function expectedApproverRole(SubmissionStatus $status): ?string
    {
        return match ($status) {
            SubmissionStatus::WaitingSpv => Role::SPV,
            SubmissionStatus::WaitingManager => Role::MANAGER,
            SubmissionStatus::WaitingDirector => Role::DIRECTOR,
            default => null,
        };
    }

    /**
     * Submit a draft submission into the workflow.
     */
    public function submit(Submission $submission, User $actor): Submission
    {
        if ($submission->status !== SubmissionStatus::Draft) {
            throw new RuntimeException('Hanya pengajuan berstatus Draft yang dapat diajukan.');
        }

        if ($submission->user_id !== $actor->id) {
            throw new RuntimeException('Anda tidak berhak mengajukan pengajuan ini.');
        }

        return DB::transaction(function () use ($submission, $actor) {
            $submission->load('category');

            // Pre-check budget for non-PO ≤ 5jt path (SPV will also check)
            // Budget insufficiency at submit for low value is checked at SPV step per diagram.
            // For transparency, still allow submit; rejection happens at approver budget check.

            if (! $submission->number) {
                $submission->number = $this->generateNumber();
            }

            $initialStatus = $this->determineInitialStatus($submission);

            $submission->update([
                'status' => $initialStatus,
                'submitted_at' => now(),
                'submission_date' => $submission->submission_date ?? now()->toDateString(),
                'rejected_at' => null,
                'reject_reason' => null,
            ]);

            ActivityLog::record(
                'submitted',
                "Pengajuan {$submission->number} diajukan oleh {$actor->name}. Status: {$initialStatus->label()}",
                $actor->id,
                $submission->id,
                ['status' => $initialStatus->value]
            );

            return $submission->fresh(['category', 'user', 'approvals']);
        });
    }

    /**
     * Process approve or reject by SPV / Manager / Director.
     */
    public function processApproval(
        Submission $submission,
        User $actor,
        string $action,
        ?string $notes = null
    ): Submission {
        $action = strtolower($action);
        if (! in_array($action, ['approve', 'reject'], true)) {
            throw new InvalidArgumentException('Aksi harus approve atau reject.');
        }

        $expectedRole = $this->expectedApproverRole($submission->status);
        if (! $expectedRole) {
            throw new RuntimeException('Pengajuan ini tidak menunggu approval.');
        }

        if (! $actor->hasRole($expectedRole)) {
            throw new RuntimeException('Anda tidak berhak melakukan approval pada tahap ini.');
        }

        return DB::transaction(function () use ($submission, $actor, $action, $notes, $expectedRole) {
            $submission->load('category');

            if ($action === 'reject') {
                return $this->reject($submission, $actor, $expectedRole, $notes ?? 'Ditolak oleh approver.');
            }

            // Budget check when SPV or Manager is the decision point for non-PO
            if (in_array($expectedRole, [Role::SPV, Role::MANAGER], true)
                && ! $submission->category->is_po_product
            ) {
                $budgetOk = $this->checkCategoryBudget($submission);
                if (! $budgetOk) {
                    return $this->reject(
                        $submission,
                        $actor,
                        $expectedRole,
                        'Budget kategori tidak mencukupi.'
                    );
                }
            }

            Approval::create([
                'submission_id' => $submission->id,
                'user_id' => $actor->id,
                'role_slug' => $expectedRole,
                'action' => 'approve',
                'notes' => $notes,
                'acted_at' => now(),
            ]);

            $nextStatus = $this->determineNextStatus($submission, $expectedRole);

            $submission->update([
                'status' => $nextStatus,
            ]);

            ActivityLog::record(
                'approved',
                "{$actor->roleName()} ({$actor->name}) menyetujui {$submission->number}. Status berikutnya: {$nextStatus->label()}",
                $actor->id,
                $submission->id,
                ['role' => $expectedRole, 'next_status' => $nextStatus->value]
            );

            return $submission->fresh(['category', 'user', 'approvals.user']);
        });
    }

    /**
     * Finance processes payment after all approvals.
     */
    public function processPayment(
        Submission $submission,
        User $actor,
        bool $sufficient,
        ?string $notes = null
    ): Submission {
        if ($submission->status !== SubmissionStatus::WaitingFinance) {
            throw new RuntimeException('Pengajuan tidak dalam status Waiting Finance.');
        }

        if (! $actor->isFinance()) {
            throw new RuntimeException('Hanya Finance yang dapat memproses pembayaran.');
        }

        return DB::transaction(function () use ($submission, $actor, $sufficient, $notes) {
            $balance = CompanyBalance::current();
            $amount = (float) $submission->amount;

            if (! $sufficient || ! $balance->isSufficient($amount)) {
                return $this->reject(
                    $submission,
                    $actor,
                    Role::FINANCE,
                    $notes ?: 'Saldo perusahaan tidak mencukupi.'
                );
            }

            $before = (float) $balance->amount;
            $after = $before - $amount;

            $balance->update(['amount' => $after]);

            Payment::create([
                'submission_id' => $submission->id,
                'user_id' => $actor->id,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'notes' => $notes,
                'paid_at' => now(),
            ]);

            // Increase used budget
            $this->consumeBudget($submission);

            $submission->update([
                'status' => SubmissionStatus::Paid,
            ]);

            ActivityLog::record(
                'paid',
                "Finance ({$actor->name}) memproses pembayaran {$submission->number} sebesar Rp ".number_format($amount, 0, ',', '.'),
                $actor->id,
                $submission->id,
                ['amount' => $amount, 'balance_after' => $after]
            );

            return $submission->fresh(['category', 'user', 'approvals.user', 'payment']);
        });
    }

    private function reject(
        Submission $submission,
        User $actor,
        string $roleSlug,
        string $reason
    ): Submission {
        Approval::create([
            'submission_id' => $submission->id,
            'user_id' => $actor->id,
            'role_slug' => $roleSlug,
            'action' => 'reject',
            'notes' => $reason,
            'acted_at' => now(),
        ]);

        $submission->update([
            'status' => SubmissionStatus::Rejected,
            'rejected_at' => now(),
            'reject_reason' => $reason,
        ]);

        ActivityLog::record(
            'rejected',
            "{$actor->name} menolak {$submission->number}. Alasan: {$reason}",
            $actor->id,
            $submission->id,
            ['role' => $roleSlug, 'reason' => $reason]
        );

        return $submission->fresh(['category', 'user', 'approvals.user']);
    }

    public function checkCategoryBudget(Submission $submission): bool
    {
        $budget = Budget::query()
            ->where('category_id', $submission->category_id)
            ->where('period_year', now()->year)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $budget) {
            return false;
        }

        return $budget->isSufficient((float) $submission->amount);
    }

    private function consumeBudget(Submission $submission): void
    {
        $budget = Budget::query()
            ->where('category_id', $submission->category_id)
            ->where('period_year', now()->year)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if ($budget) {
            $budget->increment('used_amount', (float) $submission->amount);
        }
    }
}
