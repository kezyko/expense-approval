<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\CompanyBalance;
use App\Models\Payment;
use App\Models\Submission;
use App\Services\WorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private WorkflowService $workflow) {}

    public function index(): View
    {
        abort_unless(auth()->user()->isFinance(), 403);

        $submissions = Submission::with(['user', 'category'])
            ->where('status', SubmissionStatus::WaitingFinance)
            ->latest('submitted_at')
            ->paginate(15);

        $payments = Payment::with(['submission', 'user'])
            ->latest('paid_at')
            ->limit(15)
            ->get();

        $balance = CompanyBalance::current();

        return view('finance.index', compact('submissions', 'payments', 'balance'));
    }

    public function show(Submission $submission): View
    {
        $this->authorize('processPayment', $submission);

        $submission->load(['user.role', 'category', 'approvals.user', 'activityLogs.user']);
        $balance = CompanyBalance::current();

        return view('finance.show', compact('submission', 'balance'));
    }

    public function process(ProcessPaymentRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('processPayment', $submission);

        $decision = $request->validated('decision');
        $sufficient = $decision === 'pay';

        try {
            $this->workflow->processPayment(
                $submission,
                $request->user(),
                $sufficient,
                $request->validated('notes')
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = $sufficient
            ? 'Pembayaran berhasil diproses. Status: Paid.'
            : 'Pengajuan ditolak karena saldo tidak mencukupi / keputusan finance.';

        return redirect()->route('finance.index')->with('success', $msg);
    }
}
