<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Http\Requests\ProcessApprovalRequest;
use App\Models\Submission;
use App\Services\WorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private WorkflowService $workflow) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = match (true) {
            $user->isSpv() => SubmissionStatus::WaitingSpv,
            $user->isManager() => SubmissionStatus::WaitingManager,
            $user->isDirector() => SubmissionStatus::WaitingDirector,
            default => null,
        };

        abort_unless($status, 403);

        $submissions = Submission::with(['user', 'category'])
            ->where('status', $status)
            ->latest('submitted_at')
            ->paginate(15);

        $history = Submission::with(['user', 'category'])
            ->whereHas('approvals', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->limit(10)
            ->get();

        return view('approvals.index', [
            'submissions' => $submissions,
            'history' => $history,
            'inboxStatus' => $status,
        ]);
    }

    public function show(Submission $submission): View
    {
        $this->authorize('approve', $submission);

        $submission->load(['user.role', 'category', 'approvals.user', 'activityLogs.user']);

        return view('approvals.show', compact('submission'));
    }

    public function process(ProcessApprovalRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('approve', $submission);

        try {
            $this->workflow->processApproval(
                $submission,
                $request->user(),
                $request->validated('action'),
                $request->validated('notes')
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = $request->validated('action') === 'approve'
            ? 'Pengajuan berhasil disetujui.'
            : 'Pengajuan berhasil ditolak.';

        return redirect()->route('approvals.index')->with('success', $msg);
    }
}
