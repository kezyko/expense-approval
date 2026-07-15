<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\Category;
use App\Models\Role;
use App\Models\Submission;
use App\Models\User;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_low_value_goes_spv_then_finance(): void
    {
        $wf = app(WorkflowService::class);
        $staff = User::where('email', 'staff@test.com')->first();
        $spv = User::where('email', 'spv@test.com')->first();
        $fin = User::where('email', 'finance@test.com')->first();
        $cat = Category::where('slug', 'operasional')->first();

        $s = Submission::create([
            'user_id' => $staff->id,
            'category_id' => $cat->id,
            'submission_date' => now(),
            'amount' => 1_000_000,
            'description' => 'Test workflow low value amount path for automated unit testing.',
            'status' => SubmissionStatus::Draft,
        ]);

        $wf->submit($s, $staff);
        $this->assertEquals(SubmissionStatus::WaitingSpv, $s->fresh()->status);

        $wf->processApproval($s->fresh(), $spv, 'approve', 'ok');
        $this->assertEquals(SubmissionStatus::WaitingFinance, $s->fresh()->status);

        $wf->processPayment($s->fresh(), $fin, true, 'paid');
        $this->assertEquals(SubmissionStatus::Paid, $s->fresh()->status);
    }

    public function test_po_product_goes_to_director(): void
    {
        $wf = app(WorkflowService::class);
        $staff = User::where('email', 'staff@test.com')->first();
        $po = Category::where('slug', 'po-produk')->first();

        $s = Submission::create([
            'user_id' => $staff->id,
            'category_id' => $po->id,
            'submission_date' => now(),
            'amount' => 5_000_000,
            'description' => 'Test PO product path should go directly to director approval.',
            'status' => SubmissionStatus::Draft,
        ]);

        $wf->submit($s, $staff);
        $this->assertEquals(SubmissionStatus::WaitingDirector, $s->fresh()->status);
    }

    public function test_staff_can_login_and_see_dashboard(): void
    {
        $staff = User::where('email', 'staff@test.com')->first();

        $response = $this->actingAs($staff)->get('/dashboard');
        $response->assertOk();
    }

    public function test_spv_can_open_approval_inbox(): void
    {
        $spv = User::where('email', 'spv@test.com')->first();
        $this->actingAs($spv)->get('/approvals')->assertOk();
    }

    public function test_staff_cannot_open_approvals(): void
    {
        $staff = User::where('email', 'staff@test.com')->first();
        $this->actingAs($staff)->get('/approvals')->assertForbidden();
    }
}
