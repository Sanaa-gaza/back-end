<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use App\Models\TenderCategory;
use App\Models\User;
use Database\Seeders\TenderCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the Sprint 3 phase A schema rules that endpoints will rely on:
 * the automatic free trial, reference numbers, and consistent factory states.
 */
class TenderSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_institution_gets_a_thirty_day_trial_automatically(): void
    {
        // Whole seconds: the column does not store microseconds.
        $this->freezeSecond();

        $user = User::factory()->create(['role' => 'institution']);

        $institution = Institution::create([
            'user_id' => $user->id,
            'institution_name' => 'مؤسسة الاختبار',
            'commercial_registration_number' => 'CR-1234567',
            'activity_type' => 'تعليم',
            'license_file_path' => 'uploads/license.pdf',
            'status' => 'pending',
        ]);

        $this->assertTrue($institution->fresh()->trial_ends_at->equalTo(now()->addDays(30)));
        $this->assertNull($institution->fresh()->subscription_ends_at);
    }

    public function test_draft_tender_has_no_reference_number(): void
    {
        $tender = Tender::factory()->draft()->create();

        $this->assertSame('draft', $tender->fresh()->status);
        $this->assertNull($tender->fresh()->reference_number);
    }

    public function test_published_tender_gets_a_formatted_reference_number(): void
    {
        $tender = Tender::factory()->open()->create();

        $expected = sprintf('TEN-%s-%04d', $tender->created_at->format('Y'), $tender->id);
        $this->assertSame($expected, $tender->fresh()->reference_number);
    }

    public function test_tender_states_produce_the_expected_status(): void
    {
        foreach (['open', 'paused', 'awarded', 'completed', 'cancelled'] as $state) {
            $this->assertSame($state, Tender::factory()->{$state}()->create()->fresh()->status);
        }
    }

    public function test_only_an_open_tender_before_its_deadline_accepts_offers(): void
    {
        $this->assertTrue(Tender::factory()->open()->create()->isAcceptingOffers());
        $this->assertFalse(Tender::factory()->pastDeadline()->create()->isAcceptingOffers());
        $this->assertFalse(Tender::factory()->paused()->create()->isAcceptingOffers());
        $this->assertFalse(Tender::factory()->draft()->create()->isAcceptingOffers());
    }

    public function test_offer_price_items_add_up_to_the_offer_total(): void
    {
        $offer = Offer::factory()->withItems()->create(['total_price' => 124500]);

        $this->assertSame(124500.0, (float) $offer->priceItems()->sum('amount'));
        $this->assertCount(3, $offer->technicalItems);
        $this->assertStringStartsWith('OFF-', $offer->fresh()->reference_number);
    }

    public function test_offer_internal_note_is_hidden_from_serialization(): void
    {
        $offer = Offer::factory()->create(['internal_note' => 'ملاحظة سرية']);

        $this->assertArrayNotHasKey('internal_note', $offer->toArray());
    }

    public function test_project_links_the_tender_institution_with_the_offer_provider(): void
    {
        $project = Project::factory()->executing()->create();

        $this->assertSame($project->offer->tender_id, $project->tender_id);
        $this->assertSame($project->tender->institution_id, $project->institution_id);
        $this->assertSame($project->offer->provider_id, $project->provider_id);
        $this->assertSame('accepted', $project->offer->status);
        $this->assertSame('awarded', $project->tender->status);
        $this->assertStringStartsWith('PRJ-', $project->fresh()->reference_number);
    }

    public function test_completed_project_also_completes_its_tender(): void
    {
        $project = Project::factory()->completed()->create();

        $this->assertSame('completed', $project->tender->fresh()->status);
    }

    public function test_tender_category_seeder_matches_the_frontend_slugs(): void
    {
        $this->seed(TenderCategorySeeder::class);
        $this->seed(TenderCategorySeeder::class); // idempotent

        $this->assertEqualsCanonicalizing(
            ['construction', 'maintenance', 'electrical', 'plumbing', 'supply', 'furnishing', 'other'],
            TenderCategory::pluck('slug')->all()
        );
    }
}
