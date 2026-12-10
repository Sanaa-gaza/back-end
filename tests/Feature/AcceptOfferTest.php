<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use App\Models\User;
use App\Notifications\OfferAccepted;
use App\Notifications\OfferNotSelected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** POST /api/institution/offers/{offer}/accept — awards the tender and creates the project. */
class AcceptOfferTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function accept(Offer $offer, array $body = ['confirm' => true], ?User $as = null)
    {
        return $this->postJson("/api/institution/offers/{$offer->id}/accept", $body, $this->authHeaders($as ?? $offer->tender->institution->user));
    }

    public function test_accepting_awards_the_tender_rejects_the_rest_and_creates_the_project(): void
    {
        $tender = Tender::factory()->open()->create(['title' => 'ترميم مدرسة في خان يونس']);
        $winner = Offer::factory()->for($tender)->shortlisted()->create(['total_price' => 124500, 'execution_duration_days' => 96]);
        $other = Offer::factory()->for($tender)->create();
        $alreadyRejected = Offer::factory()->for($tender)->rejected()->create(['rejection_reason' => 'سبب قديم']);
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $response = $this->accept($winner)
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.tender.status', 'awarded')
            ->assertJsonPath('data.can_decide', false);

        $project = Project::sole();
        $response->assertJsonPath('data.project_id', $project->id);
        $this->assertSame('pending', $project->status);
        $this->assertSame($winner->id, $project->offer_id);
        $this->assertSame($winner->provider_id, $project->provider_id);
        $this->assertSame($tender->institution_id, $project->institution_id);
        $this->assertSame('ترميم مدرسة في خان يونس', $project->title);
        $this->assertEquals(124500, $project->contract_value);
        $this->assertSame(96, $project->duration_days);
        $this->assertStringStartsWith('PRJ-', $project->reference_number);

        $this->assertSame('awarded', $tender->fresh()->status);
        $this->assertSame('rejected', $other->fresh()->status);
        $this->assertSame('تمت ترسية المناقصة على عرض آخر', $other->fresh()->rejection_reason);
        $this->assertSame('سبب قديم', $alreadyRejected->fresh()->rejection_reason);
        $this->assertSame('withdrawn', $withdrawn->fresh()->status);

        $this->assertTrue($tender->activities()->where('event', 'offer.accepted')->exists());
        $this->assertTrue($project->activities()->where('event', 'project.created')->exists());
    }

    public function test_notifies_the_winner_and_the_other_applicants_only(): void
    {
        Notification::fake();
        $tender = Tender::factory()->open()->create();
        $winner = Offer::factory()->for($tender)->create();
        $other = Offer::factory()->for($tender)->reviewed()->create();
        $alreadyRejected = Offer::factory()->for($tender)->rejected()->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->accept($winner)->assertOk();

        Notification::assertSentTo($winner->provider, OfferAccepted::class);
        Notification::assertSentTo($other->provider, OfferNotSelected::class);
        Notification::assertNotSentTo($alreadyRejected->provider, OfferNotSelected::class);
        Notification::assertNotSentTo($withdrawn->provider, OfferNotSelected::class);
        Notification::assertNotSentTo($winner->provider, OfferNotSelected::class);
    }

    public function test_accept_is_allowed_before_the_deadline_and_on_paused_tenders(): void
    {
        $this->accept(Offer::factory()->for(Tender::factory()->paused())->create())->assertOk();
        $this->accept(Offer::factory()->for(Tender::factory()->open()->state(['offers_deadline' => now()->addWeek()]))->create())->assertOk();
    }

    public function test_confirmation_is_required(): void
    {
        $offer = Offer::factory()->create();

        $this->accept($offer, [])->assertUnprocessable()->assertJsonValidationErrors('confirm');
        $this->assertSame(0, Project::count());
    }

    public function test_a_tender_cannot_be_awarded_twice(): void
    {
        $tender = Tender::factory()->open()->create();
        $first = Offer::factory()->for($tender)->create();
        $second = Offer::factory()->for($tender)->create();

        $this->accept($first)->assertOk();
        $this->accept($second)->assertStatus(409);

        $this->assertSame(1, Project::count());
        $this->assertSame('accepted', $first->fresh()->status);
    }

    public function test_rejected_offer_cannot_be_accepted(): void
    {
        $this->accept(Offer::factory()->rejected()->create())->assertStatus(409);
        $this->assertSame(0, Project::count());
    }

    public function test_another_institution_cannot_accept(): void
    {
        $offer = Offer::factory()->create();

        $this->accept($offer, ['confirm' => true], Institution::factory()->create()->user)->assertForbidden();
        $this->assertSame(0, Project::count());
    }
}
