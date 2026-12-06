<?php

namespace Tests\Feature;

use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderListTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function list(Institution $institution, array $query = [])
    {
        return $this->getJson('/api/institution/tenders?'.http_build_query($query), $this->authHeaders($institution->user));
    }

    /** One institution with tenders in every status: 2 open, 1 paused, 1 awarded, 1 completed, 1 cancelled, 2 drafts. */
    private function institutionWithEveryStatus(): Institution
    {
        $institution = Institution::factory()->approved()->create();

        Tender::factory()->count(2)->for($institution)->open()->create();
        Tender::factory()->for($institution)->paused()->create();
        Tender::factory()->for($institution)->awarded()->create();
        Tender::factory()->for($institution)->completed()->create();
        Tender::factory()->for($institution)->cancelled()->create();
        Tender::factory()->count(2)->for($institution)->draft()->create();

        return $institution;
    }

    public function test_lists_only_own_tenders_with_tab_counts(): void
    {
        $institution = $this->institutionWithEveryStatus();
        Tender::factory()->count(3)->open()->create(); // another institution's

        $this->list($institution)
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => [
                'tenders' => [['id', 'reference_number', 'draft_number', 'title', 'status', 'category', 'location',
                    'offers_deadline', 'is_accepting_offers', 'offers_count', 'completion_percent', 'published_at', 'updated_at']],
                'meta' => ['current_page', 'last_page', 'total', 'counts'],
            ], 'message'])
            ->assertJsonPath('data.meta.total', 8)
            ->assertJsonPath('data.meta.counts', [
                'all' => 8, 'open' => 3, 'awarded' => 1, 'completed' => 1, 'cancelled' => 1, 'draft' => 2,
            ]);
    }

    public function test_open_tab_includes_paused_tenders(): void
    {
        $institution = $this->institutionWithEveryStatus();

        $statuses = collect($this->list($institution, ['status' => 'open'])->json('data.tenders'))->pluck('status');

        $this->assertCount(3, $statuses);
        $this->assertEqualsCanonicalizing(['open', 'open', 'paused'], $statuses->all());
    }

    public function test_each_tab_filters_by_its_status(): void
    {
        $institution = $this->institutionWithEveryStatus();

        foreach (['awarded' => 1, 'completed' => 1, 'cancelled' => 1, 'draft' => 2] as $tab => $expected) {
            $this->list($institution, ['status' => $tab])
                ->assertJsonCount($expected, 'data.tenders')
                ->assertJsonPath('data.tenders.0.status', $tab);
        }
    }

    public function test_search_matches_title_or_reference_and_counts_follow_it(): void
    {
        $institution = Institution::factory()->approved()->create();
        $school = Tender::factory()->for($institution)->open()->create(['title' => 'ترميم مدرسة الشاطئ']);
        Tender::factory()->for($institution)->draft()->create(['title' => 'ترميم مدرسة الرمال']);
        Tender::factory()->for($institution)->open()->create(['title' => 'تمديدات كهرباء']);

        $this->list($institution, ['search' => 'مدرسة'])
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.meta.counts.open', 1)
            ->assertJsonPath('data.meta.counts.draft', 1);

        $this->list($institution, ['search' => $school->fresh()->reference_number])
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.tenders.0.id', $school->id);
    }

    public function test_search_treats_percent_sign_literally(): void
    {
        $institution = Institution::factory()->approved()->create();
        Tender::factory()->for($institution)->open()->create(['title' => 'ترميم مدرسة']);

        $this->list($institution, ['search' => '%'])->assertJsonPath('data.meta.total', 0);
    }

    public function test_row_shows_location_and_offers_count(): void
    {
        $institution = Institution::factory()->approved()->create();
        $tender = Tender::factory()->for($institution)->open()->create();
        Offer::factory()->count(3)->for($tender)->create();

        $row = $this->list($institution)->json('data.tenders.0');

        $this->assertSame(3, $row['offers_count']);
        $this->assertSame($tender->governorate->name.' - '.$tender->area->name, $row['location']);
        $this->assertNull($row['completion_percent']);
    }

    public function test_draft_rows_show_completion_and_draft_number(): void
    {
        $institution = Institution::factory()->approved()->create();
        Tender::factory()->for($institution)->draft()->create();

        $row = $this->list($institution)->json('data.tenders.0');

        $this->assertNotNull($row['completion_percent']);
        $this->assertMatchesRegularExpression('/^DRF-/', $row['draft_number']);
        $this->assertNull($row['reference_number']);
    }

    public function test_results_are_paginated_by_fifteen(): void
    {
        $institution = Institution::factory()->approved()->create();
        Tender::factory()->count(17)->for($institution)->draft()->create();

        $this->list($institution)->assertJsonCount(15, 'data.tenders')->assertJsonPath('data.meta.last_page', 2);
        $this->list($institution, ['page' => 2])->assertJsonCount(2, 'data.tenders');
    }

    public function test_unknown_tab_is_rejected(): void
    {
        $institution = Institution::factory()->create();

        $this->list($institution, ['status' => 'paused'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_guest_cannot_list(): void
    {
        $this->getJson('/api/institution/tenders')->assertUnauthorized();
    }

    public function test_other_roles_cannot_list(): void
    {
        $craftsman = Craftsman::factory()->create();

        $this->getJson('/api/institution/tenders', $this->authHeaders($craftsman->user))->assertForbidden();
    }

    public function test_suspended_institution_cannot_list(): void
    {
        $institution = Institution::factory()->create();
        $institution->user->forceFill(['status' => 'suspended'])->save();

        $this->list($institution)->assertForbidden();
    }
}
