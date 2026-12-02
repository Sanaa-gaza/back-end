<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishTenderTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    /** A draft with every mandatory field filled, owned by an institution in the given state. */
    private function readyDraft(?Institution $institution = null): Tender
    {
        $institution ??= Institution::factory()->approved()->inTrial()->create();

        return Tender::factory()->for($institution)->create([
            'status' => 'draft',
            'published_at' => null,
            'offers_deadline' => now()->addDays(7),
        ]);
    }

    private function publish(Tender $tender, array $body = ['confirm' => true], ?User $as = null)
    {
        $as ??= $tender->institution->user;

        return $this->postJson("/api/institution/tenders/{$tender->id}/publish", $body, $this->authHeaders($as));
    }

    public function test_complete_draft_is_published(): void
    {
        $tender = $this->readyDraft();

        $response = $this->publish($tender);

        $expected = sprintf('TEN-%s-%04d', $tender->created_at->format('Y'), $tender->id);
        $response->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.reference_number', $expected)
            ->assertJsonPath('data.draft_number', null)
            ->assertJsonPath('data.is_accepting_offers', true)
            ->assertJsonPath('data.completion_percent', 100);

        $this->assertNotNull($tender->fresh()->published_at);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Tender::class,
            'subject_id' => $tender->id,
            'actor_id' => $tender->institution->user_id,
            'event' => 'tender.published',
        ]);
    }

    public function test_missing_fields_are_reported_by_name(): void
    {
        $tender = Tender::factory()->for(Institution::factory()->approved()->inTrial())->draft()->create();

        $this->publish($tender)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'scope_of_work', 'qualification_requirements', 'estimated_budget',
                'execution_duration_days', 'offers_deadline',
            ]);

        $this->assertSame('draft', $tender->fresh()->status);
    }

    public function test_deadline_less_than_an_hour_away_is_rejected(): void
    {
        $tender = $this->readyDraft();
        $tender->update(['offers_deadline' => now()->addMinutes(30)]);

        $this->publish($tender)->assertUnprocessable()->assertJsonValidationErrors('offers_deadline');
    }

    public function test_area_not_in_governorate_blocks_publishing(): void
    {
        $tender = $this->readyDraft();
        $tender->update(['area_id' => Area::factory()->create()->id]);

        $this->publish($tender)->assertUnprocessable()->assertJsonValidationErrors('area_id');
    }

    public function test_confirmation_is_required(): void
    {
        $tender = $this->readyDraft();

        $this->publish($tender, [])->assertUnprocessable()->assertJsonValidationErrors('confirm');
    }

    public function test_unapproved_institution_cannot_publish(): void
    {
        $tender = $this->readyDraft(Institution::factory()->inTrial()->create(['status' => 'pending']));

        $this->publish($tender)->assertForbidden()->assertJsonPath('code', 'account_not_approved');
        $this->assertSame('draft', $tender->fresh()->status);
    }

    public function test_institution_with_expired_trial_cannot_publish(): void
    {
        $tender = $this->readyDraft(Institution::factory()->approved()->trialExpired()->create());

        $this->publish($tender)->assertForbidden()->assertJsonPath('code', 'subscription_required');
        $this->assertSame('draft', $tender->fresh()->status);
    }

    public function test_subscribed_institution_can_publish_after_trial(): void
    {
        $tender = $this->readyDraft(Institution::factory()->approved()->subscribed()->create());

        $this->publish($tender)->assertOk();
    }

    public function test_already_published_tender_returns_409(): void
    {
        $tender = Tender::factory()->for(Institution::factory()->approved()->inTrial())->open()->create();

        $this->publish($tender)->assertStatus(409);
    }

    public function test_another_institution_cannot_publish_the_draft(): void
    {
        $tender = $this->readyDraft();
        $other = Institution::factory()->approved()->inTrial()->create();

        $this->publish($tender, ['confirm' => true], $other->user)->assertForbidden();
        $this->assertSame('draft', $tender->fresh()->status);
    }

    public function test_other_roles_cannot_publish(): void
    {
        $tender = $this->readyDraft();
        $craftsman = Craftsman::factory()->create(['status' => 'approved']);

        $this->publish($tender, ['confirm' => true], $craftsman->user)->assertForbidden();
    }

    public function test_guest_cannot_publish(): void
    {
        $tender = $this->readyDraft();

        $this->postJson("/api/institution/tenders/{$tender->id}/publish", ['confirm' => true])->assertUnauthorized();
    }
}
