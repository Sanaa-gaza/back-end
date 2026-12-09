<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/offers (14.png). */
class OfferListTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function list(Institution $institution, string $query = '')
    {
        return $this->getJson('/api/institution/offers'.$query, $this->authHeaders($institution->user));
    }

    public function test_lists_offers_on_own_tenders_with_row_fields(): void
    {
        $institution = Institution::factory()->create();
        $tender = Tender::factory()->open()->for($institution)->create(['title' => 'ترميم مدرسة']);
        $provider = User::factory()->create(['role' => 'contractor', 'full_name' => 'شركة الأفق للمقاولات']);
        $offer = Offer::factory()->for($tender)->create(['provider_id' => $provider->id, 'total_price' => 20000, 'execution_duration_days' => 86]);
        Offer::factory()->for($tender)->create();
        Offer::factory()->create(); // another institution's tender

        $this->list($institution)
            ->assertOk()
            ->assertJsonCount(2, 'data.offers')
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonFragment([
                'id' => $offer->id,
                'total_price' => 20000,
                'execution_duration_days' => 86,
            ])
            ->assertJsonPath('data.offers.0.tender.title', 'ترميم مدرسة')
            ->assertJsonPath('data.offers.0.tender.applicants_count', 2)
            ->assertJsonMissingPath('data.offers.0.internal_note');
    }

    public function test_withdrawn_offers_are_hidden_everywhere(): void
    {
        $institution = Institution::factory()->create();
        $tender = Tender::factory()->open()->for($institution)->create();
        Offer::factory()->for($tender)->create();
        Offer::factory()->for($tender)->withdrawn()->create();

        $this->list($institution)
            ->assertOk()
            ->assertJsonCount(1, 'data.offers')
            ->assertJsonPath('data.meta.counts.all', 1)
            ->assertJsonPath('data.offers.0.tender.applicants_count', 1);

        $this->list($institution, '?status=withdrawn')->assertUnprocessable();
    }

    public function test_stage_tabs_and_counts(): void
    {
        $institution = Institution::factory()->create();
        Offer::factory()->for(Tender::factory()->open()->for($institution))->create();
        Offer::factory()->for(Tender::factory()->paused()->for($institution))->create();
        Offer::factory()->accepted()->for(Tender::factory()->awarded()->for($institution))->create();
        Offer::factory()->accepted()->for(Tender::factory()->completed()->for($institution))->create();
        Offer::factory()->rejected()->for(Tender::factory()->cancelled()->for($institution))->create();

        $this->list($institution, '?stage=awaiting')
            ->assertOk()
            ->assertJsonCount(2, 'data.offers')
            ->assertJsonPath('data.meta.counts', ['all' => 5, 'awaiting' => 2, 'executing' => 1, 'completed' => 1]);

        $this->list($institution, '?stage=executing')->assertJsonCount(1, 'data.offers');
        $this->list($institution, '?stage=completed')->assertJsonCount(1, 'data.offers');
    }

    public function test_offer_status_filter(): void
    {
        $institution = Institution::factory()->create();
        $tender = Tender::factory()->open()->for($institution)->create();
        Offer::factory()->for($tender)->create();
        $shortlisted = Offer::factory()->for($tender)->shortlisted()->create();

        $this->list($institution, '?status=shortlisted')
            ->assertOk()
            ->assertJsonCount(1, 'data.offers')
            ->assertJsonPath('data.offers.0.id', $shortlisted->id);
    }

    public function test_search_by_tender_title_or_provider_name(): void
    {
        $institution = Institution::factory()->create();
        $school = Tender::factory()->open()->for($institution)->create(['title' => 'ترميم مدرسة']);
        $clinic = Tender::factory()->open()->for($institution)->create(['title' => 'بناء مجمع طبي']);
        Offer::factory()->for($school)->create();
        $byName = Offer::factory()->for($clinic)->create([
            'provider_id' => User::factory()->create(['role' => 'contractor', 'full_name' => 'مؤسسة النخبة'])->id,
        ]);
        Offer::factory()->for($clinic)->create();

        $this->list($institution, '?search='.urlencode('مدرسة'))
            ->assertJsonCount(1, 'data.offers')
            ->assertJsonPath('data.meta.counts.all', 1);

        $this->list($institution, '?search='.urlencode('النخبة'))
            ->assertJsonCount(1, 'data.offers')
            ->assertJsonPath('data.offers.0.id', $byName->id);
    }

    public function test_listing_does_not_change_offer_status(): void
    {
        $institution = Institution::factory()->create();
        $offer = Offer::factory()->for(Tender::factory()->open()->for($institution))->create();

        $this->list($institution)->assertOk();

        $this->assertSame('new', $offer->fresh()->status);
    }

    public function test_invalid_stage_is_rejected(): void
    {
        $this->list(Institution::factory()->create(), '?stage=draft')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stage');
    }

    public function test_only_institutions_can_list(): void
    {
        $this->getJson('/api/institution/offers', $this->authHeaders(User::factory()->create(['role' => 'contractor'])))
            ->assertForbidden();
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/api/institution/offers')->assertUnauthorized();
    }
}
