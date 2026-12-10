<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/offers/{offer} and the internal note (16, 18, 19.png). */
class OfferDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function show(Offer $offer, ?User $as = null)
    {
        return $this->getJson("/api/institution/offers/{$offer->id}", $this->authHeaders($as ?? $offer->tender->institution->user));
    }

    public function test_details_include_summary_technical_financial_documents_and_provider(): void
    {
        $offer = Offer::factory()->withItems()->create(['total_price' => 124500, 'internal_note' => 'سعر منافس']);
        Attachment::create([
            'owner_type' => Offer::class,
            'owner_id' => $offer->id,
            'file_path' => 'uploads/offer-plan.pdf',
            'file_type' => 'application/pdf',
            'original_name' => 'خطة التنفيذ.pdf',
        ]);
        Project::factory()->completed()->create(['provider_id' => $offer->provider_id]);

        $response = $this->show($offer)->assertOk()
            ->assertJsonPath('data.id', $offer->id)
            ->assertJsonPath('data.reference_number', $offer->reference_number)
            ->assertJsonPath('data.tender.id', $offer->tender_id)
            ->assertJsonPath('data.total_price', 124500)
            ->assertJsonPath('data.validity_days', 90)
            ->assertJsonCount(3, 'data.strengths')
            ->assertJsonCount(3, 'data.technical_items')
            ->assertJsonPath('data.technical_items.0.number', 1)
            ->assertJsonCount(4, 'data.price_items')
            ->assertJsonPath('data.attachments_count', 1)
            ->assertJsonPath('data.attachments.0.name', 'خطة التنفيذ.pdf')
            ->assertJsonPath('data.provider.id', $offer->provider_id)
            ->assertJsonPath('data.provider.completed_projects_count', 1)
            ->assertJsonPath('data.internal_note', 'سعر منافس')
            ->assertJsonPath('data.can_decide', true);

        $this->assertEqualsWithDelta(124500, collect($response->json('data.price_items'))->sum('amount'), 0.001);
    }

    public function test_first_open_marks_a_new_offer_reviewed(): void
    {
        $offer = Offer::factory()->create();

        $this->show($offer)->assertOk()->assertJsonPath('data.status', 'reviewed');

        $offer->refresh();
        $this->assertSame('reviewed', $offer->status);
        $this->assertNotNull($offer->reviewed_at);
    }

    public function test_opening_does_not_downgrade_other_statuses(): void
    {
        $offer = Offer::factory()->shortlisted()->create();

        $this->show($offer)->assertOk()->assertJsonPath('data.status', 'shortlisted');
    }

    public function test_withdrawn_offer_is_not_found(): void
    {
        $this->show(Offer::factory()->withdrawn()->create())->assertNotFound();
    }

    public function test_another_institution_is_forbidden(): void
    {
        $offer = Offer::factory()->create();

        $this->show($offer, Institution::factory()->create()->user)->assertForbidden();
        $this->assertSame('new', $offer->fresh()->status);
    }

    public function test_internal_note_is_saved_and_cleared(): void
    {
        $offer = Offer::factory()->create();
        $headers = $this->authHeaders($offer->tender->institution->user);

        $this->putJson("/api/institution/offers/{$offer->id}/note", ['internal_note' => 'نراجع الضمان'], $headers)
            ->assertOk()
            ->assertJsonPath('data.internal_note', 'نراجع الضمان');

        $this->putJson("/api/institution/offers/{$offer->id}/note", ['internal_note' => ''], $headers)
            ->assertOk()
            ->assertJsonPath('data.internal_note', null);

        $this->putJson("/api/institution/offers/{$offer->id}/note", ['internal_note' => str_repeat('a', 1001)], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('internal_note');
    }

    public function test_internal_note_never_leaves_the_institution_lists(): void
    {
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->create(['internal_note' => 'سري']);
        $headers = $this->authHeaders($tender->institution->user);

        $this->assertStringNotContainsString('سري', $this->getJson('/api/institution/offers', $headers)->getContent());
        $this->assertStringNotContainsString('سري', $this->getJson("/api/institution/tenders/{$tender->id}/offers", $headers)->getContent());
        $this->assertArrayNotHasKey('internal_note', Offer::first()->toArray());
    }
}
