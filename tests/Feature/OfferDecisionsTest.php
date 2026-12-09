<?php

namespace Tests\Feature;

use App\Models\Correspondence;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Shortlist, reject and "طلب توضيح" (S3-07). */
class OfferDecisionsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function act(string $method, Offer $offer, string $action, array $body = [], ?User $as = null)
    {
        return $this->json($method, "/api/institution/offers/{$offer->id}/{$action}", $body, $this->authHeaders($as ?? $offer->tender->institution->user));
    }

    public function test_shortlist_and_remove(): void
    {
        Notification::fake();
        $offer = Offer::factory()->reviewed()->create();

        $this->act('POST', $offer, 'shortlist')->assertOk()->assertJsonPath('data.status', 'shortlisted');
        $this->act('POST', $offer, 'shortlist')->assertStatus(409);
        $this->act('DELETE', $offer, 'shortlist')->assertOk()->assertJsonPath('data.status', 'reviewed');
        $this->act('DELETE', $offer, 'shortlist')->assertStatus(409);

        // Internal: the provider is not told.
        Notification::assertNothingSent();
        $this->assertSame(2, $offer->tender->activities()->whereIn('event', ['offer.shortlisted', 'offer.unshortlisted'])->count());
    }

    public function test_shortlisting_a_new_offer_marks_it_reviewed_too(): void
    {
        $offer = Offer::factory()->create();

        $this->act('POST', $offer, 'shortlist')->assertOk();

        $this->assertNotNull($offer->fresh()->reviewed_at);
    }

    public function test_reject_with_reason_notifies_the_provider(): void
    {
        $offer = Offer::factory()->shortlisted()->create();

        $this->act('POST', $offer, 'reject', ['reason' => 'مدة التنفيذ أطول من المطلوب'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'مدة التنفيذ أطول من المطلوب')
            ->assertJsonPath('data.can_decide', false);

        $notification = $offer->provider->notifications()->sole();
        $this->assertSame('offer.rejected', $notification->type);
        $this->assertStringContainsString('مدة التنفيذ أطول من المطلوب', $notification->data['body']);
        $this->assertTrue($offer->tender->activities()->where('event', 'offer.rejected')->exists());
    }

    public function test_reject_requires_a_reason(): void
    {
        $this->act('POST', Offer::factory()->create(), 'reject', ['reason' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_decided_offers_and_closed_tenders_answer_409(): void
    {
        $this->act('POST', Offer::factory()->rejected()->create(), 'reject', ['reason' => 'x'])->assertStatus(409);
        $this->act('POST', Offer::factory()->for(Tender::factory()->cancelled())->create(), 'shortlist')->assertStatus(409);
        $this->act('POST', Offer::factory()->for(Tender::factory()->awarded())->create(), 'reject', ['reason' => 'x'])->assertStatus(409);
    }

    public function test_clarification_request_creates_a_letter_and_notifies(): void
    {
        $offer = Offer::factory()->reviewed()->create();

        $response = $this->act('POST', $offer, 'clarification-request', [
            'subject' => 'تفصيل بند الأعمال الكهربائية',
            'body' => 'يرجى توضيح مكونات بند الأعمال الكهربائية وكمياتها.',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'clarification_request')
            ->assertJsonPath('data.offer_id', $offer->id);

        $letter = Correspondence::sole();
        $this->assertSame($response->json('data.reference_number'), $letter->reference_number);
        $this->assertStringStartsWith('COR-', $letter->reference_number);
        $this->assertSame($offer->tender->institution->user_id, $letter->sender_id);
        $this->assertSame($offer->provider_id, $letter->recipient_id);
        $this->assertSame('new', $letter->status);

        $notification = $offer->provider->notifications()->sole();
        $this->assertSame('offer.clarification_requested', $notification->type);
        $this->assertSame('requests', $notification->data['category']);

        // The offer itself does not change status.
        $this->assertSame('reviewed', $offer->fresh()->status);
    }

    public function test_clarification_request_validation(): void
    {
        $this->act('POST', Offer::factory()->create(), 'clarification-request', ['subject' => str_repeat('a', 151)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject', 'body']);
    }

    public function test_withdrawn_offer_is_not_found_and_other_institution_is_forbidden(): void
    {
        $this->act('POST', Offer::factory()->withdrawn()->create(), 'shortlist')->assertNotFound();

        $offer = Offer::factory()->create();
        $this->act('POST', $offer, 'reject', ['reason' => 'x'], Institution::factory()->create()->user)->assertForbidden();
        $this->assertSame('new', $offer->fresh()->status);
    }
}
