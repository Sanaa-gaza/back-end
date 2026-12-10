<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Contractor;
use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Service;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/tenders/{tender}/offers (15.png). */
class TenderOffersTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function applicants(Tender $tender, string $query = '', ?User $as = null)
    {
        return $this->getJson(
            "/api/institution/tenders/{$tender->id}/offers".$query,
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_header_and_craftsman_card(): void
    {
        $tender = Tender::factory()->open()->create(['estimated_budget' => 150000, 'execution_duration_days' => 102]);
        $area = Area::factory()->create(['name' => 'المواصي']);
        $user = User::factory()->create([
            'role' => 'craftsman',
            'full_name' => 'أحمد خالد',
            'governorate_id' => $area->governorate_id,
            'area_id' => $area->id,
        ]);
        Craftsman::factory()->create([
            'user_id' => $user->id,
            'craft_id' => Service::factory()->create(['name' => 'سباكة'])->id,
            'bio' => 'أقدم خدمات الترميم وصيانة الأثاث الخشبي',
            'years_experience' => 8,
            'status' => 'approved',
        ]);
        Offer::factory()->for($tender)->create(['provider_id' => $user->id, 'total_price' => 1980]);

        $this->applicants($tender)
            ->assertOk()
            ->assertJsonPath('data.tender.id', $tender->id)
            ->assertJsonPath('data.tender.applicants_count', 1)
            ->assertJsonPath('data.tender.estimated_budget', 150000)
            ->assertJsonPath('data.tender.execution_duration_days', 102)
            ->assertJsonPath('data.offers.0.total_price', 1980)
            ->assertJsonPath('data.offers.0.provider.name', 'أحمد خالد')
            ->assertJsonPath('data.offers.0.provider.type', 'craftsman')
            ->assertJsonPath('data.offers.0.provider.specialization', 'سباكة')
            ->assertJsonPath('data.offers.0.provider.years_experience', 8)
            ->assertJsonPath('data.offers.0.provider.bio', 'أقدم خدمات الترميم وصيانة الأثاث الخشبي')
            ->assertJsonPath('data.offers.0.provider.is_verified', true)
            ->assertJsonMissingPath('data.offers.0.provider.id_selfie_path')
            ->assertJsonMissingPath('data.offers.0.provider.email')
            ->assertJsonMissingPath('data.offers.0.internal_note');

        $this->assertStringContainsString('المواصي', $this->applicants($tender)->json('data.offers.0.provider.location'));
    }

    public function test_contractor_card_uses_specialization_and_description(): void
    {
        $tender = Tender::factory()->open()->create();
        $user = User::factory()->create(['role' => 'contractor']);
        Contractor::factory()->create([
            'user_id' => $user->id,
            'main_specialization' => 'أعمال الطرق',
            'description' => 'شركة مقاولات عامة',
            'years_experience' => 15,
        ]);
        Offer::factory()->for($tender)->create(['provider_id' => $user->id]);

        $this->applicants($tender)
            ->assertOk()
            ->assertJsonPath('data.offers.0.provider.specialization', 'أعمال الطرق')
            ->assertJsonPath('data.offers.0.provider.bio', 'شركة مقاولات عامة')
            ->assertJsonPath('data.offers.0.provider.years_experience', 15)
            ->assertJsonPath('data.offers.0.provider.photo_path', null);
    }

    public function test_sorting(): void
    {
        $tender = Tender::factory()->open()->create();
        $cheap = Offer::factory()->for($tender)->create(['total_price' => 10000, 'execution_duration_days' => 90, 'submitted_at' => now()->subDays(3)]);
        $pricey = Offer::factory()->for($tender)->create(['total_price' => 90000, 'execution_duration_days' => 30, 'submitted_at' => now()->subDays(2)]);
        $middle = Offer::factory()->for($tender)->create(['total_price' => 50000, 'execution_duration_days' => 60, 'submitted_at' => now()->subDay()]);

        $ids = fn (string $query) => collect($this->applicants($tender, $query)->json('data.offers'))->pluck('id')->all();

        $this->assertSame([$middle->id, $pricey->id, $cheap->id], $ids(''));
        $this->assertSame([$cheap->id, $middle->id, $pricey->id], $ids('?sort=price_asc'));
        $this->assertSame([$pricey->id, $middle->id, $cheap->id], $ids('?sort=price_desc'));
        $this->assertSame([$pricey->id, $middle->id, $cheap->id], $ids('?sort=duration_asc'));
    }

    public function test_status_filter_and_counts_without_withdrawn(): void
    {
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->count(2)->create();
        Offer::factory()->for($tender)->shortlisted()->create();
        Offer::factory()->for($tender)->withdrawn()->create();

        $this->applicants($tender, '?status=shortlisted')
            ->assertOk()
            ->assertJsonCount(1, 'data.offers')
            ->assertJsonPath('data.tender.applicants_count', 3)
            ->assertJsonPath('data.meta.status_counts', [
                'all' => 3, 'new' => 2, 'reviewed' => 0, 'shortlisted' => 1, 'accepted' => 0, 'rejected' => 0,
            ]);

        $this->applicants($tender)->assertJsonCount(3, 'data.offers');
    }

    public function test_invalid_sort_is_rejected(): void
    {
        $this->applicants(Tender::factory()->open()->create(), '?sort=random')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }

    public function test_another_institution_is_forbidden(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->applicants($tender, '', Institution::factory()->create()->user)->assertForbidden();
    }
}
