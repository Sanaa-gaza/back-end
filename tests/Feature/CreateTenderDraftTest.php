<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Service;
use App\Models\TenderCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateTenderDraftTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    public function test_institution_creates_a_draft_with_only_a_title(): void
    {
        $institution = Institution::factory()->create(['institution_name' => 'جمعية الأمل']);

        $response = $this->postJson('/api/institution/tenders', ['title' => 'ترميم مدرسة في خان يونس'], $this->authHeaders($institution->user));

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.title', 'ترميم مدرسة في خان يونس')
            ->assertJsonPath('data.reference_number', null)
            ->assertJsonPath('data.contact.name', 'جمعية الأمل')
            ->assertJsonPath('data.contact.email', $institution->user->email)
            ->assertJsonPath('data.completion_percent', 9); // 1 of 11 mandatory fields

        $id = $response->json('data.id');
        $this->assertMatchesRegularExpression('/^DRF-\d{4}-\d{4}$/', $response->json('data.draft_number'));
        $this->assertDatabaseHas('tenders', ['id' => $id, 'institution_id' => $institution->id, 'status' => 'draft']);
    }

    public function test_draft_can_include_step_one_fields_and_services(): void
    {
        $institution = Institution::factory()->create();
        $area = Area::factory()->create();
        $category = TenderCategory::factory()->create();
        $services = Service::factory()->count(2)->create();

        $response = $this->postJson('/api/institution/tenders', [
            'title' => 'ترميم مدرسة',
            'category_id' => $category->id,
            'governorate_id' => $area->governorate_id,
            'area_id' => $area->id,
            'latitude' => 31.3462,
            'longitude' => 34.3061,
            'service_ids' => $services->pluck('id')->all(),
        ], $this->authHeaders($institution->user));

        $response->assertCreated()
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.area.id', $area->id)
            ->assertJsonPath('data.latitude', 31.3462)
            ->assertJsonCount(2, 'data.services');
    }

    public function test_title_is_required(): void
    {
        $institution = Institution::factory()->create();

        $this->postJson('/api/institution/tenders', ['description' => 'وصف'], $this->authHeaders($institution->user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_area_must_belong_to_the_governorate(): void
    {
        $institution = Institution::factory()->create();
        $area = Area::factory()->create();
        $otherArea = Area::factory()->create();

        $this->postJson('/api/institution/tenders', [
            'title' => 'ترميم مدرسة',
            'governorate_id' => $area->governorate_id,
            'area_id' => $otherArea->id,
        ], $this->authHeaders($institution->user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_id');
    }

    public function test_location_outside_gaza_is_rejected(): void
    {
        $institution = Institution::factory()->create();

        $this->postJson('/api/institution/tenders', [
            'title' => 'ترميم مدرسة',
            'latitude' => 31.95, // Jerusalem
            'longitude' => 35.23,
        ], $this->authHeaders($institution->user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_unapproved_institution_can_still_create_drafts(): void
    {
        $institution = Institution::factory()->trialExpired()->create(['status' => 'pending']);

        $this->postJson('/api/institution/tenders', ['title' => 'مسودة'], $this->authHeaders($institution->user))
            ->assertCreated();
    }

    public function test_guest_cannot_create_a_draft(): void
    {
        $this->postJson('/api/institution/tenders', ['title' => 'مسودة'])->assertUnauthorized();
    }

    public function test_other_roles_cannot_create_a_draft(): void
    {
        $craftsman = Craftsman::factory()->create();

        $this->postJson('/api/institution/tenders', ['title' => 'مسودة'], $this->authHeaders($craftsman->user))
            ->assertForbidden();
    }

    public function test_suspended_institution_cannot_create_a_draft(): void
    {
        $institution = Institution::factory()->create();
        $institution->user->forceFill(['status' => 'suspended'])->save();

        $this->postJson('/api/institution/tenders', ['title' => 'مسودة'], $this->authHeaders($institution->user))
            ->assertForbidden();
    }
}
