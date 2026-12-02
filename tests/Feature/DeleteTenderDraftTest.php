<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteTenderDraftTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    public function test_owner_deletes_a_draft_with_its_attachments_and_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/terms.pdf', 'pdf');
        $tender = Tender::factory()->draft()->create();
        $attachment = $tender->attachments()->create(['file_path' => 'uploads/terms.pdf', 'file_type' => 'application/pdf']);

        $this->deleteJson("/api/institution/tenders/{$tender->id}", [], $this->authHeaders($tender->institution->user))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('tenders', ['id' => $tender->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('public')->assertMissing('uploads/terms.pdf');
    }

    public function test_published_tender_cannot_be_deleted(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->deleteJson("/api/institution/tenders/{$tender->id}", [], $this->authHeaders($tender->institution->user))
            ->assertStatus(409);

        $this->assertDatabaseHas('tenders', ['id' => $tender->id]);
    }

    public function test_another_institution_cannot_delete_the_draft(): void
    {
        $tender = Tender::factory()->draft()->create();
        $other = Institution::factory()->create();

        $this->deleteJson("/api/institution/tenders/{$tender->id}", [], $this->authHeaders($other->user))
            ->assertForbidden();

        $this->assertDatabaseHas('tenders', ['id' => $tender->id]);
    }

    public function test_guest_cannot_delete(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->deleteJson("/api/institution/tenders/{$tender->id}")->assertUnauthorized();
    }
}
