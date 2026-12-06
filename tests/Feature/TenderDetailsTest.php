<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function show(Tender $tender, ?User $as = null)
    {
        return $this->getJson("/api/institution/tenders/{$tender->id}", $this->authHeaders($as ?? $tender->institution->user));
    }

    public function test_details_include_offers_count_and_publishing_stats(): void
    {
        $tender = Tender::factory()->open()->create(['views_count' => 284, 'saves_count' => 31]);
        Offer::factory()->count(12)->for($tender)->create();

        $this->show($tender)
            ->assertOk()
            ->assertJsonPath('data.offers_count', 12)
            ->assertJsonPath('data.stats', ['views_count' => 284, 'saves_count' => 31, 'inquiries_count' => 0])
            ->assertJsonPath('data.project_id', null);
    }

    public function test_awarded_tender_points_to_its_project(): void
    {
        $project = Project::factory()->create();

        $this->show($project->tender)->assertJsonPath('data.project_id', $project->id);
    }

    public function test_another_institution_cannot_view(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->show($tender, Institution::factory()->create()->user)->assertForbidden();
    }

    public function test_unknown_tender_returns_404(): void
    {
        $institution = Institution::factory()->create();

        $this->getJson('/api/institution/tenders/999', $this->authHeaders($institution->user))->assertNotFound();
    }

    public function test_guest_cannot_view(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->getJson("/api/institution/tenders/{$tender->id}")->assertUnauthorized();
    }
}
