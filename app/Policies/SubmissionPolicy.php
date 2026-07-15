<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Role;
use App\Models\Submission;
use App\Models\User;
use App\Services\WorkflowService;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    public function view(User $user, Submission $submission): bool
    {
        if ($user->isStaff()) {
            return $submission->user_id === $user->id;
        }

        // Approvers & finance can view relevant submissions
        return $user->isApprover() || $user->isFinance();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Submission $submission): bool
    {
        return $user->isStaff()
            && $submission->user_id === $user->id
            && $submission->isEditable();
    }

    public function delete(User $user, Submission $submission): bool
    {
        return $user->isStaff()
            && $submission->user_id === $user->id
            && $submission->isDraft();
    }

    public function submit(User $user, Submission $submission): bool
    {
        return $user->isStaff()
            && $submission->user_id === $user->id
            && $submission->isDraft();
    }

    public function approve(User $user, Submission $submission): bool
    {
        $expected = app(WorkflowService::class)->expectedApproverRole($submission->status);

        return $expected !== null && $user->hasRole($expected);
    }

    public function processPayment(User $user, Submission $submission): bool
    {
        return $user->isFinance()
            && $submission->status === SubmissionStatus::WaitingFinance;
    }
}
