<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Requests\UpdateSubmissionRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Submission;
use App\Services\WorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(private WorkflowService $workflow) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Submission::class);

        $user = $request->user();

        $query = Submission::with(['user', 'category'])->latest();

        if ($user->isStaff()) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $submissions = $query->paginate(15)->withQueryString();

        return view('submissions.index', [
            'submissions' => $submissions,
            'statuses' => SubmissionStatus::cases(),
            'filterStatus' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Submission::class);

        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('submissions.create', compact('categories'));
    }

    public function store(StoreSubmissionRequest $request): RedirectResponse
    {
        $this->authorize('create', Submission::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['status'] = SubmissionStatus::Draft;
        $data['submission_date'] = $data['submission_date'] ?? now()->toDateString();

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $data['attachment_path'] = $file->store('attachments', 'public');
            $data['attachment_original_name'] = $file->getClientOriginalName();
        }

        unset($data['attachment']);

        $submission = Submission::create($data);

        ActivityLog::record(
            'created',
            "Draft pengajuan dibuat oleh {$request->user()->name}",
            $request->user()->id,
            $submission->id
        );

        if ($request->boolean('submit_now')) {
            try {
                $this->workflow->submit($submission, $request->user());

                return redirect()
                    ->route('submissions.show', $submission)
                    ->with('success', 'Pengajuan berhasil dibuat dan diajukan.');
            } catch (\Throwable $e) {
                return redirect()
                    ->route('submissions.show', $submission)
                    ->with('warning', 'Draft tersimpan, namun gagal diajukan: '.$e->getMessage());
            }
        }

        return redirect()
            ->route('submissions.show', $submission)
            ->with('success', 'Draft pengajuan berhasil disimpan.');
    }

    public function show(Submission $submission): View
    {
        $this->authorize('view', $submission);

        $submission->load([
            'user.role',
            'category',
            'approvals.user',
            'payment.user',
            'activityLogs.user',
        ]);

        return view('submissions.show', compact('submission'));
    }

    public function edit(Submission $submission): View
    {
        $this->authorize('update', $submission);

        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('submissions.edit', compact('submission', 'categories'));
    }

    public function update(UpdateSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('update', $submission);

        $data = $request->validated();

        if ($request->hasFile('attachment')) {
            if ($submission->attachment_path) {
                Storage::disk('public')->delete($submission->attachment_path);
            }
            $file = $request->file('attachment');
            $data['attachment_path'] = $file->store('attachments', 'public');
            $data['attachment_original_name'] = $file->getClientOriginalName();
        }

        unset($data['attachment']);
        $submission->update($data);

        ActivityLog::record(
            'updated',
            "Draft pengajuan diperbarui oleh {$request->user()->name}",
            $request->user()->id,
            $submission->id
        );

        return redirect()
            ->route('submissions.show', $submission)
            ->with('success', 'Pengajuan berhasil diperbarui.');
    }

    public function destroy(Submission $submission): RedirectResponse
    {
        $this->authorize('delete', $submission);

        if ($submission->attachment_path) {
            Storage::disk('public')->delete($submission->attachment_path);
        }

        $id = $submission->id;
        $submission->delete();

        ActivityLog::record(
            'deleted',
            'Draft pengajuan dihapus',
            auth()->id(),
            null,
            ['submission_id' => $id]
        );

        return redirect()
            ->route('submissions.index')
            ->with('success', 'Draft pengajuan berhasil dihapus.');
    }

    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('submit', $submission);

        try {
            $this->workflow->submit($submission, $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('submissions.show', $submission)
            ->with('success', 'Pengajuan berhasil dikirim ke alur approval.');
    }
}
