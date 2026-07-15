<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\Category;
use App\Models\CompanyBalance;
use App\Models\Submission;
use App\Models\User;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private WorkflowService $wf;

    private User $staff;

    private User $spv;

    private User $manager;

    private User $director;

    private User $finance;

    private Category $ops;

    private Category $po;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->wf = app(WorkflowService::class);
        $this->staff = User::where('email', 'staff@test.com')->first();
        $this->spv = User::where('email', 'spv@test.com')->first();
        $this->manager = User::where('email', 'manager@test.com')->first();
        $this->director = User::where('email', 'direktur@test.com')->first();
        $this->finance = User::where('email', 'finance@test.com')->first();
        $this->ops = Category::where('slug', 'operasional')->first();
        $this->po = Category::where('slug', 'po-produk')->first();
    }

    private function makeDraft(float $amount, ?Category $category = null): Submission
    {
        return Submission::create([
            'user_id' => $this->staff->id,
            'category_id' => ($category ?? $this->ops)->id,
            'submission_date' => now(),
            'amount' => $amount,
            'description' => 'Automated workflow test submission with sufficient description length.',
            'status' => SubmissionStatus::Draft,
        ]);
    }

    public function test_low_value_goes_spv_then_finance_then_paid(): void
    {
        $s = $this->makeDraft(1_000_000);
        $this->wf->submit($s, $this->staff);
        $this->assertEquals(SubmissionStatus::WaitingSpv, $s->fresh()->status);

        $this->wf->processApproval($s->fresh(), $this->spv, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingFinance, $s->fresh()->status);

        $this->wf->processPayment($s->fresh(), $this->finance, true, 'paid');
        $this->assertEquals(SubmissionStatus::Paid, $s->fresh()->status);
        $this->assertNotNull($s->fresh()->payment);
    }

    public function test_mid_value_goes_spv_manager_finance(): void
    {
        $s = $this->makeDraft(6_000_000);
        $this->wf->submit($s, $this->staff);
        $this->assertEquals(SubmissionStatus::WaitingSpv, $s->fresh()->status);

        $this->wf->processApproval($s->fresh(), $this->spv, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingManager, $s->fresh()->status);

        $this->wf->processApproval($s->fresh(), $this->manager, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingFinance, $s->fresh()->status);
    }

    public function test_high_value_includes_director(): void
    {
        $s = $this->makeDraft(12_000_000);
        $this->wf->submit($s, $this->staff);
        $this->wf->processApproval($s->fresh(), $this->spv, 'approve', 'ok');
        $this->wf->processApproval($s->fresh(), $this->manager, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingDirector, $s->fresh()->status);

        $this->wf->processApproval($s->fresh(), $this->director, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingFinance, $s->fresh()->status);
    }

    public function test_po_product_goes_to_director(): void
    {
        $s = $this->makeDraft(5_000_000, $this->po);
        $this->wf->submit($s, $this->staff);
        $this->assertEquals(SubmissionStatus::WaitingDirector, $s->fresh()->status);
    }

    public function test_reject_sets_rejected_status(): void
    {
        $s = $this->makeDraft(1_000_000);
        $this->wf->submit($s, $this->staff);
        $this->wf->processApproval($s->fresh(), $this->spv, 'reject', 'Dokumen kurang lengkap');

        $s = $s->fresh();
        $this->assertEquals(SubmissionStatus::Rejected, $s->status);
        $this->assertSame('Dokumen kurang lengkap', $s->reject_reason);
    }

    public function test_finance_rejects_when_balance_insufficient(): void
    {
        CompanyBalance::current()->update(['amount' => 100]);

        $s = $this->makeDraft(1_000_000);
        $this->wf->submit($s, $this->staff);
        $this->wf->processApproval($s->fresh(), $this->spv, 'approve', 'ok');
        $this->wf->processPayment($s->fresh(), $this->finance, true, 'try pay');

        $this->assertEquals(SubmissionStatus::Rejected, $s->fresh()->status);
    }

    public function test_staff_can_login_and_see_dashboard(): void
    {
        $this->actingAs($this->staff)->get('/dashboard')->assertOk();
    }

    public function test_spv_can_open_approval_inbox(): void
    {
        $this->actingAs($this->spv)->get('/approvals')->assertOk();
    }

    public function test_staff_cannot_open_approvals(): void
    {
        $this->actingAs($this->staff)->get('/approvals')->assertForbidden();
    }

    public function test_staff_can_create_submission_via_http(): void
    {
        $response = $this->actingAs($this->staff)->post('/submissions', [
            'category_id' => $this->ops->id,
            'submission_date' => now()->toDateString(),
            'amount' => 2_500_000,
            'description' => 'HTTP create test for staff submission form endpoint validation.',
            'submit_now' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('submissions', [
            'user_id' => $this->staff->id,
            'amount' => 2_500_000,
            'status' => SubmissionStatus::WaitingSpv->value,
        ]);
    }

    public function test_submission_number_is_generated(): void
    {
        $s = $this->makeDraft(500_000);
        $this->wf->submit($s, $this->staff);
        $this->assertMatchesRegularExpression('/^PGJ-\d{8}-\d{4}$/', $s->fresh()->number);
    }
}
