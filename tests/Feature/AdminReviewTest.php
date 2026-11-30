<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_approves_a_pending_request_and_it_is_recorded(): void
    {
        $request = AidRequest::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/admin/requests/{$request->id}/approve", ['comments' => 'Documents verified.'])
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('reviews.0.decision', 'approve')
            ->assertJsonPath('reviews.0.admin.id', $this->admin->id);

        $this->assertDatabaseHas('request_reviews', [
            'request_id' => $request->id, 'admin_id' => $this->admin->id,
            'decision' => 'approve', 'comments' => 'Documents verified.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id, 'action' => 'request.approved',
            'target_type' => 'aid_request', 'target_id' => $request->id,
        ]);
    }

    public function test_reject_requires_a_reason(): void
    {
        $request = AidRequest::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/admin/requests/{$request->id}/reject")
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertDatabaseCount('request_reviews', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->postJson("/api/admin/requests/{$request->id}/reject", ['reason' => 'The documents are not readable.'])
            ->assertOk()->assertJsonPath('status', 'rejected')
            ->assertJsonPath('rejection_reason', 'The documents are not readable.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.rejected', 'target_id' => $request->id]);
    }

    public function test_request_info_requires_a_message_and_beneficiary_sees_it(): void
    {
        $request = AidRequest::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/admin/requests/{$request->id}/request-info")
            ->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson("/api/admin/requests/{$request->id}/request-info", ['message' => 'Please upload an ID copy.'])
            ->assertOk()->assertJsonPath('status', 'needs_info');

        Sanctum::actingAs($request->beneficiary);
        $this->getJson("/api/requests/{$request->id}")
            ->assertOk()->assertJsonPath('admin_note', 'Please upload an ID copy.');

        // The beneficiary edits -> back to pending -> admin can approve.
        $this->putJson("/api/requests/{$request->id}", ['description' => 'ID copy uploaded.'])
            ->assertOk()->assertJsonPath('status', 'pending');

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/admin/requests/{$request->id}/approve")->assertOk();
        $this->assertDatabaseCount('request_reviews', 2);
    }

    public function test_decision_on_a_non_pending_request_is_refused_with_422(): void
    {
        $request = AidRequest::factory()->approved()->create();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/admin/requests/{$request->id}/reject", ['reason' => 'Changed my mind.'])
            ->assertUnprocessable()->assertJsonPath('current_status', 'approved');

        $this->assertSame('approved', $request->fresh()->status->value);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_non_admins_cannot_review(): void
    {
        $request = AidRequest::factory()->create();
        Sanctum::actingAs(User::factory()->donor()->create());
        $this->postJson("/api/admin/requests/{$request->id}/approve")->assertForbidden();

        Sanctum::actingAs($request->beneficiary);
        $this->postJson("/api/admin/requests/{$request->id}/approve")->assertForbidden();
        $this->getJson('/api/admin/requests')->assertForbidden();
    }

    public function test_admin_list_filters_by_status_category_and_duplicate(): void
    {
        $pending = AidRequest::factory()->create(['possible_duplicate' => true]);
        AidRequest::factory()->approved()->create();
        AidRequest::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/admin/requests')->assertOk()
            ->assertJsonCount(3, 'data')->assertJsonStructure(['data', 'links', 'meta']);
        $this->getJson('/api/admin/requests?status=pending')->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/requests?duplicate=1')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)->assertJsonPath('data.0.possible_duplicate', true);
        $this->getJson('/api/admin/requests?category='.$pending->category_id)->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/requests?category='.$pending->category->slug)->assertJsonCount(1, 'data');
    }

    public function test_admin_detail_includes_documents_reviews_and_beneficiary_contact(): void
    {
        $request = AidRequest::factory()->create();
        RequestDocument::factory()->for($request, 'aidRequest')->create();
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/admin/requests/{$request->id}")->assertOk()
            ->assertJsonPath('beneficiary.email', $request->beneficiary->email)
            ->assertJsonCount(1, 'documents')
            ->assertJsonStructure(['reviews', 'possible_duplicate']);
    }

    public function test_document_download_is_limited_to_owner_and_admin(): void
    {
        Storage::fake('local');
        $request = AidRequest::factory()->create();
        Sanctum::actingAs($request->beneficiary);
        $docId = $this->post("/api/requests/{$request->id}/documents", [
            'documents' => [UploadedFile::fake()->create('proof.pdf', 50, 'application/pdf')],
        ])->assertCreated()->json('0.id');

        // Owner
        $this->get("/api/documents/{$docId}/download")->assertOk()->assertDownload('proof.pdf');

        // Admin
        Sanctum::actingAs($this->admin);
        $this->get("/api/documents/{$docId}/download")->assertOk();

        // Donor and another beneficiary
        Sanctum::actingAs(User::factory()->donor()->create());
        $this->get("/api/documents/{$docId}/download")->assertForbidden();
        Sanctum::actingAs(User::factory()->beneficiary()->create());
        $this->get("/api/documents/{$docId}/download")->assertForbidden();
    }
}
