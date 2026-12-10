<?php

namespace Tests\Feature;

use App\Models\Contractor;
use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/tenders/{tender}/offers/compare (17.png). */
class CompareOffersTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function compare(Tender $tender, array $ids, ?User $as = null)
    {
        $query = http_build_query(['ids' => $ids]);

        return $this->getJson(
            "/api/institution/tenders/{$tender->id}/offers/compare?{$query}",
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    private function craftsmanOffer(Tender $tender, float $avgRating, int $reviews, array $offer = []): Offer
    {
        $user = User::factory()->create(['role' => 'craftsman']);
        Craftsman::factory()->create([
            'user_id' => $user->id,
            'avg_rating' => $avgRating,
            'reviews_count' => $reviews,
            'years_experience' => 12,
        ]);

        return Offer::factory()->for($tender)->create(['provider_id' => $user->id, ...$offer]);
    }

    public function test_columns_keep_requested_order_with_badges_and_rating_percent(): void
    {
        $tender = Tender::factory()->open()->create();
        $current = $this->craftsmanOffer($tender, 4.3, 20, ['total_price' => 124500, 'execution_duration_days' => 96, 'warranty_months' => 24]);
        $cheapest = $this->craftsmanOffer($tender, 4.2, 9, ['total_price' => 118750, 'execution_duration_days' => 104, 'warranty_months' => 18]);
        $fastest = $this->craftsmanOffer($tender, 4.05, 31, ['total_price' => 131200, 'execution_duration_days' => 92, 'warranty_months' => 24]);

        $this->compare($tender, [$current->id, $cheapest->id, $fastest->id])
            ->assertOk()
            ->assertJsonPath('data.tender.id', $tender->id)
            ->assertJsonCount(3, 'data.offers')
            ->assertJsonPath('data.offers.0.id', $current->id)
            ->assertJsonPath('data.offers.0.badges', [])
            ->assertJsonPath('data.offers.0.rating_percent', 86)
            ->assertJsonPath('data.offers.0.reviews_count', 20)
            ->assertJsonPath('data.offers.0.years_experience', 12)
            ->assertJsonPath('data.offers.0.warranty_months', 24)
            ->assertJsonPath('data.offers.1.id', $cheapest->id)
            ->assertJsonPath('data.offers.1.badges', ['lowest_price'])
            ->assertJsonPath('data.offers.1.rating_percent', 84)
            ->assertJsonPath('data.offers.2.badges', ['fastest'])
            ->assertJsonPath('data.offers.2.rating_percent', 81);
    }

    public function test_ties_share_the_badge(): void
    {
        $tender = Tender::factory()->open()->create();
        $a = Offer::factory()->for($tender)->create(['total_price' => 50000, 'execution_duration_days' => 60]);
        $b = Offer::factory()->for($tender)->create(['total_price' => 50000, 'execution_duration_days' => 60]);

        $this->compare($tender, [$a->id, $b->id])
            ->assertOk()
            ->assertJsonPath('data.offers.0.badges', ['lowest_price', 'fastest'])
            ->assertJsonPath('data.offers.1.badges', ['lowest_price', 'fastest']);
    }

    public function test_no_reviews_and_contractors_have_no_rating_yet(): void
    {
        $tender = Tender::factory()->open()->create();
        $unrated = $this->craftsmanOffer($tender, 0, 0);
        $contractor = User::factory()->create(['role' => 'contractor']);
        Contractor::factory()->create(['user_id' => $contractor->id, 'years_experience' => 9]);
        $contractorOffer = Offer::factory()->for($tender)->create(['provider_id' => $contractor->id]);

        $this->compare($tender, [$unrated->id, $contractorOffer->id])
            ->assertOk()
            ->assertJsonPath('data.offers.0.rating_percent', null)
            ->assertJsonPath('data.offers.1.rating_percent', null)
            ->assertJsonPath('data.offers.1.years_experience', 9);
    }

    public function test_needs_two_to_three_distinct_offers(): void
    {
        $tender = Tender::factory()->open()->create();
        $offers = Offer::factory()->for($tender)->count(4)->create();

        $this->compare($tender, [$offers[0]->id])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->compare($tender, $offers->pluck('id')->all())->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->compare($tender, [$offers[0]->id, $offers[0]->id])->assertUnprocessable()->assertJsonValidationErrors('ids.0');
    }

    public function test_offers_from_another_tender_or_withdrawn_are_rejected(): void
    {
        $tender = Tender::factory()->open()->create();
        $mine = Offer::factory()->for($tender)->create();
        $foreign = Offer::factory()->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->compare($tender, [$mine->id, $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->compare($tender, [$mine->id, $withdrawn->id])->assertUnprocessable()->assertJsonValidationErrors('ids');
    }

    public function test_comparison_does_not_change_status(): void
    {
        $tender = Tender::factory()->open()->create();
        $offers = Offer::factory()->for($tender)->count(2)->create();

        $this->compare($tender, $offers->pluck('id')->all())->assertOk();

        $this->assertSame(['new', 'new'], $offers->map->fresh()->pluck('status')->all());
    }

    public function test_another_institution_is_forbidden(): void
    {
        $tender = Tender::factory()->open()->create();
        $offers = Offer::factory()->for($tender)->count(2)->create();

        $this->compare($tender, $offers->pluck('id')->all(), Institution::factory()->create()->user)->assertForbidden();
    }
}
