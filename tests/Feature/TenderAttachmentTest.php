<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenderAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function attach(Tender $tender, string $path, ?User $as = null)
    {
        return $this->postJson(
            "/api/institution/tenders/{$tender->id}/attachments",
            ['path' => $path],
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_uploaded_file_is_attached_with_its_details(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', str_repeat('a', 2048));
        $tender = Tender::factory()->draft()->create();

        $this->attach($tender, 'uploads/terms.pdf')
            ->assertCreated()
            ->assertJsonPath('data.name', 'terms.pdf')
            ->assertJsonPath('data.size_bytes', 2048)
            ->assertJsonStructure(['data' => ['id', 'name', 'mime_type', 'size_bytes', 'url', 'created_at']]);

        $this->assertDatabaseHas('attachments', [
            'owner_type' => Tender::class,
            'owner_id' => $tender->id,
            'file_path' => 'uploads/terms.pdf',
            'uploaded_by' => $tender->institution->user_id,
        ]);
    }

    public function test_attachments_appear_on_the_tender(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $tender = Tender::factory()->draft()->create();
        $this->attach($tender, 'uploads/terms.pdf')->assertCreated();

        $this->getJson("/api/institution/tenders/{$tender->id}", $this->authHeaders($tender->institution->user))
            ->assertJsonCount(1, 'data.attachments');
    }

    public function test_file_that_was_never_uploaded_is_rejected(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->attach($tender, 'uploads/ghost.pdf')->assertUnprocessable()->assertJsonValidationErrors('path');
    }

    public function test_paths_outside_the_uploads_folder_are_rejected(): void
    {
        $tender = Tender::factory()->draft()->create();

        foreach (['../.env', 'institutions/licenses/x.pdf', 'uploads/../../secret.pdf'] as $path) {
            $this->attach($tender, $path)->assertUnprocessable()->assertJsonValidationErrors('path');
        }
    }

    public function test_a_file_already_linked_elsewhere_cannot_be_attached_again(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $first = Tender::factory()->draft()->create();
        $this->attach($first, 'uploads/terms.pdf')->assertCreated();

        $second = Tender::factory()->draft()->create();
        $this->attach($second, 'uploads/terms.pdf')->assertUnprocessable()->assertJsonValidationErrors('path');
    }

    public function test_attachment_limit_is_enforced(): void
    {
        $tender = Tender::factory()->draft()->create();

        for ($i = 1; $i <= 10; $i++) {
            $tender->attachments()->create(['file_path' => "uploads/f{$i}.pdf", 'file_type' => 'application/pdf']);
        }
        Storage::disk('public')->put('uploads/f11.pdf', 'pdf');

        $this->attach($tender, 'uploads/f11.pdf')->assertUnprocessable()->assertJsonValidationErrors('path');
    }

    public function test_owner_removes_an_attachment_and_its_file(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $tender = Tender::factory()->draft()->create();
        $id = $this->attach($tender, 'uploads/terms.pdf')->json('data.id');

        $this->deleteJson("/api/institution/tenders/{$tender->id}/attachments/{$id}", [], $this->authHeaders($tender->institution->user))
            ->assertOk();

        $this->assertDatabaseMissing('attachments', ['id' => $id]);
        Storage::disk('public')->assertMissing('uploads/terms.pdf');
    }

    public function test_attachment_of_another_tender_cannot_be_removed_through_this_one(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $owner = Institution::factory()->create();
        $mine = Tender::factory()->for($owner)->draft()->create();
        $theirs = Tender::factory()->draft()->create();
        $theirAttachment = $theirs->attachments()->create(['file_path' => 'uploads/terms.pdf', 'file_type' => 'application/pdf']);

        $this->deleteJson("/api/institution/tenders/{$mine->id}/attachments/{$theirAttachment->id}", [], $this->authHeaders($owner->user))
            ->assertNotFound();

        $this->assertDatabaseHas('attachments', ['id' => $theirAttachment->id]);
    }

    public function test_attachments_cannot_change_after_publishing(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $tender = Tender::factory()->open()->create();

        $this->attach($tender, 'uploads/terms.pdf')->assertStatus(409);
    }

    public function test_another_institution_cannot_attach(): void
    {
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $tender = Tender::factory()->draft()->create();
        $other = Institution::factory()->create();

        $this->attach($tender, 'uploads/terms.pdf', $other->user)->assertForbidden();
    }

    public function test_guest_cannot_attach(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->postJson("/api/institution/tenders/{$tender->id}/attachments", ['path' => 'uploads/x.pdf'])
            ->assertUnauthorized();
    }
}
