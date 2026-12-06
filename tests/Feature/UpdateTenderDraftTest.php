<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Institution;
use App\Models\Service;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateTenderDraftTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function patchAs(User $user, Tender $tender, array $body)
    {
        return $this->patchJson("/api/institution/tenders/{$tender->id}", $body, $this->authHeaders($user));
    }

    public function test_step_two_and_three_fields_are_saved_without_touching_others(): void
    {
        $tender = Tender::factory()->draft()->create(['description' => 'وصف قديم']);

        $response = $this->patchAs($tender->institution->user, $tender, [
            'scope_of_work' => "• إزالة الأجزاء المتضررة\n• أعمال العزل\n\n- تسليم الموقع",
            'qualification_requirements' => 'سجل تجاري ساري',
            'estimated_budget' => 150000,
            'execution_duration_days' => 102,
            'offers_deadline' => now()->addDays(10)->toDateTimeString(),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.description', 'وصف قديم')
            ->assertJsonPath('data.estimated_budget', 150000)
            ->assertJsonPath('data.scope_items', ['إزالة الأجزاء المتضررة', 'أعمال العزل', 'تسليم الموقع'])
            ->assertJsonPath('data.requirement_items', ['سجل تجاري ساري']);
    }

    public function test_title_cannot_be_blanked(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->patchAs($tender->institution->user, $tender, ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_sending_only_area_is_checked_against_the_stored_governorate(): void
    {
        $tender = Tender::factory()->draft()->create();
        $foreignArea = Area::factory()->create();

        $this->patchAs($tender->institution->user, $tender, ['area_id' => $foreignArea->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_id');
    }

    public function test_services_are_replaced_and_can_be_cleared(): void
    {
        $tender = Tender::factory()->draft()->create();
        $tender->services()->attach(Service::factory()->create());
        $user = $tender->institution->user;
        $newService = Service::factory()->create();

        $this->patchAs($user, $tender, ['service_ids' => [$newService->id]])
            ->assertOk()
            ->assertJsonPath('data.services.0.id', $newService->id)
            ->assertJsonCount(1, 'data.services');

        $this->patchAs($user, $tender, ['service_ids' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.services');
    }

    public function test_deadline_in_the_past_is_rejected(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->patchAs($tender->institution->user, $tender, ['offers_deadline' => now()->subDay()->toDateTimeString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('offers_deadline');
    }

    public function test_awarded_tender_cannot_be_edited(): void
    {
        // Open/paused tenders have their own edit mode (EditPublishedTenderTest).
        $tender = Tender::factory()->awarded()->create();

        $this->patchAs($tender->institution->user, $tender, ['title' => 'عنوان جديد'])->assertStatus(409);
    }

    public function test_another_institution_cannot_edit_or_view_the_draft(): void
    {
        $tender = Tender::factory()->draft()->create();
        $other = Institution::factory()->create();

        $this->patchAs($other->user, $tender, ['title' => 'اختراق'])->assertForbidden();
        $this->getJson("/api/institution/tenders/{$tender->id}", $this->authHeaders($other->user))->assertForbidden();
        $this->assertNotSame('اختراق', $tender->fresh()->title);
    }

    public function test_owner_can_view_the_draft_to_resume_the_wizard(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->getJson("/api/institution/tenders/{$tender->id}", $this->authHeaders($tender->institution->user))
            ->assertOk()
            ->assertJsonPath('data.id', $tender->id)
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_unknown_tender_returns_404(): void
    {
        $institution = Institution::factory()->create();

        $this->patchJson('/api/institution/tenders/999', ['title' => 'x'], $this->authHeaders($institution->user))
            ->assertNotFound();
    }

    public function test_guest_cannot_edit(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->patchJson("/api/institution/tenders/{$tender->id}", ['title' => 'x'])->assertUnauthorized();
    }
}
