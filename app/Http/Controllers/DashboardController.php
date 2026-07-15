<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Models\ActivityLog;
use App\Models\CompanyBalance;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $baseQuery = Submission::query();

        if ($user->isStaff()) {
            $baseQuery->where('user_id', $user->id);
        }

        $stats = [];
        foreach (SubmissionStatus::cases() as $status) {
            $stats[$status->value] = (clone $baseQuery)->where('status', $status)->count();
        }

        $totalAmount = (clone $baseQuery)
            ->whereNotIn('status', [SubmissionStatus::Draft, SubmissionStatus::Rejected])
            ->sum('amount');

        $recentSubmissions = (clone $baseQuery)
            ->with(['user', 'category'])
            ->latest()
            ->limit(8)
            ->get();

        $pendingForMe = 0;
        if ($user->isSpv()) {
            $pendingForMe = Submission::where('status', SubmissionStatus::WaitingSpv)->count();
        } elseif ($user->isManager()) {
            $pendingForMe = Submission::where('status', SubmissionStatus::WaitingManager)->count();
        } elseif ($user->isDirector()) {
            $pendingForMe = Submission::where('status', SubmissionStatus::WaitingDirector)->count();
        } elseif ($user->isFinance()) {
            $pendingForMe = Submission::where('status', SubmissionStatus::WaitingFinance)->count();
        }

        $companyBalance = $user->isFinance() ? CompanyBalance::current() : null;

        $activities = ActivityLog::with(['user', 'submission'])
            ->when($user->isStaff(), fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('user_id', $user->id)))
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard', compact(
            'stats',
            'totalAmount',
            'recentSubmissions',
            'pendingForMe',
            'companyBalance',
            'activities'
        ));
    }
}
