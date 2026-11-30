<?php

namespace Tests\Feature;

use App\Models\AidRequest;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AidRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $beneficiary;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        $this->category = Category::where('slug', 'medical')->first();
        $this->beneficiary = User::factory()->beneficiary()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Help with surgery costs',
            'description' => 'My father needs knee surgery next month.',
            'category_id' => $this->category->id,
            'support_type' => 'financial',
            'target_amount' => 1500,
            'people_count' => 1,
            'general_location' => 'Nablus',
            'urgency' => 'high',
        ], $overrides);
    }

    public function test_categories_are_listed(): void
    {
        Sanctum::actingAs($this->beneficiary);

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(9)->assertJsonFragment(['name' => 'Elderly & disabled']);
    }

    public function test_beneficiary_creates_a_request_that_is_always_pending(): void
    {
        Sanctum::actingAs($this->beneficiary);

        $this->postJson('/api/requests', $this->payload(['status' => 'approved']))
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('category.slug', 'medical')
            ->assertJsonMissingPath('possible_duplicate');

        $this->assertDatabaseHas('aid_requests', [
            'beneficiary_id' => $this->beneficiary->id,
            'status' => 'pending',
            'possible_duplicate' => false,
        ]);
    }

    public function test_target_amount_is_required_for_financial_requests_only(): void
    {
        Sanctum::actingAs($this->beneficiary);

        $this->postJson('/api/requests', $this->payload(['target_amount' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('target_amount');

        $this->postJson('/api/requests', $this->payload(['support_type' => 'goods', 'target_amount' => null]))
            ->assertCreated()->assertJsonPath('target_amount', null);
    }

    public function test_only_beneficiaries_can_create_requests(): void
    {
        Sanctum::actingAs(User::factory()->donor()->create());

        $this->postJson('/api/requests', $this->payload())->assertForbidden();
    }

    public function test_second_open_request_in_same_category_is_flagged_not_rejected(): void
    {
        Sanctum::actingAs($this->beneficiary);

        $this->postJson('/api/requests', $this->payload())->assertCreated();
        $id = $this->postJson('/api/requests', $this->payload())->assertCreated()->json('id');

        $this->assertTrue(AidRequest::find($id)->possible_duplicate);

        // A different category is not a duplicate.
        $other = Category::where('slug', 'food')->first();
        $id3 = $this->postJson('/api/requests', $this->payload(['category_id' => $other->id]))->json('id');
        $this->assertFalse(AidRequest::find($id3)->possible_duplicate);
    }

    public function test_beneficiary_uploads_documents_to_the_private_disk(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->beneficiary);
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->create();

        $response = $this->post("/api/requests/{$request->id}/documents", [
            'documents' => [
                UploadedFile::fake()->create('report.pdf', 300, 'application/pdf'),
                UploadedFile::fake()->image('id.jpg'),
            ],
        ])->assertCreated()->assertJsonCount(2);

        $this->assertArrayNotHasKey('file_path', $response->json()[0]);

        $doc = $request->documents()->first();
        $this->assertStringStartsWith("documents/{$request->id}/", $doc->file_path);
        Storage::disk('local')->assertExists($doc->file_path);
    }

    public function test_upload_rejects_wrong_type_and_files_over_5mb(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->beneficiary);
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->create();

        $this->post("/api/requests/{$request->id}/documents", [
            'documents' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertUnprocessable()->assertJsonValidationErrors('documents.0');

        $this->post("/api/requests/{$request->id}/documents", [
            'documents' => [UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')],
        ])->assertUnprocessable()->assertJsonValidationErrors('documents.0');
    }

    public function test_other_beneficiary_gets_403(): void
    {
        Storage::fake('local');
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->create();
        Sanctum::actingAs(User::factory()->beneficiary()->create());

        $this->getJson("/api/requests/{$request->id}")->assertForbidden();
        $this->putJson("/api/requests/{$request->id}", ['title' => 'Hijacked'])->assertForbidden();
        $this->postJson("/api/requests/{$request->id}/cancel")->assertForbidden();
        $this->post("/api/requests/{$request->id}/documents", [
            'documents' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ])->assertForbidden();
    }

    public function test_my_requests_lists_only_own_and_filters_by_status(): void
    {
        AidRequest::factory()->for($this->beneficiary, 'beneficiary')->create();
        AidRequest::factory()->for($this->beneficiary, 'beneficiary')->approved()->create();
        AidRequest::factory()->create(); // someone else's
        Sanctum::actingAs($this->beneficiary);

        $this->getJson('/api/my/requests')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/my/requests?status=pending')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'pending');
        $this->getJson('/api/my/requests?status=bogus')->assertUnprocessable();
    }

    public function test_owner_can_edit_while_pending(): void
    {
        Sanctum::actingAs($this->beneficiary);
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->create();

        $this->putJson("/api/requests/{$request->id}", ['title' => 'Updated title'])
            ->assertOk()->assertJsonPath('title', 'Updated title')->assertJsonPath('status', 'pending');
    }

    public function test_editing_a_needs_info_request_sends_it_back_to_pending(): void
    {
        Sanctum::actingAs($this->beneficiary);
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->needsInfo()->create();

        $this->putJson("/api/requests/{$request->id}", ['description' => 'Added the details you asked for.'])
            ->assertOk()->assertJsonPath('status', 'pending');
    }

    public function test_edit_is_blocked_after_approval(): void
    {
        Sanctum::actingAs($this->beneficiary);
        $request = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->approved()->create();

        $this->putJson("/api/requests/{$request->id}", ['title' => 'Too late'])->assertForbidden();
        $this->assertDatabaseMissing('aid_requests', ['title' => 'Too late']);
    }

    public function test_owner_can_cancel_but_not_after_completion(): void
    {
        Sanctum::actingAs($this->beneficiary);
        $approved = AidRequest::factory()->for($this->beneficiary, 'beneficiary')->approved()->create();
        $completed = AidRequest::factory()->for($this->beneficiary, 'beneficiary')
            ->status(\App\Enums\RequestStatus::COMPLETED)->create();

        $this->postJson("/api/requests/{$approved->id}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson("/api/requests/{$completed->id}/cancel")->assertForbidden();
    }
}
