<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\TenderClarification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderClarificationTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function body(array $overrides = []): array
    {
        return [
            'category' => 'technical',
            'title' => 'توضيح متطلبات الضمان الإنشائي',
            'body' => 'يجب أن يغطي الضمان مدة لا تقل عن 10 سنوات.',
            'confirm' => true,
            ...$overrides,
        ];
    }

    private function add(Tender $tender, array $body, ?User $as = null)
    {
        return $this->postJson(
            "/api/institution/tenders/{$tender->id}/clarifications",
            $body,
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_clarification_is_published_and_applicants_are_notified(): void
    {
        $tender = Tender::factory()->open()->create();
        $offer = Offer::factory()->for($tender)->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->add($tender, $this->body())
            ->assertCreated()
            ->assertJsonPath('data.category', 'technical')
            ->assertJsonPath('data.title', 'توضيح متطلبات الضمان الإنشائي')
            ->assertJsonPath('data.author.id', $tender->institution->user_id);

        $notification = $offer->provider->notifications()->sole();
        $this->assertSame('tender.clarification_added', $notification->type);
        $this->assertSame(0, $withdrawn->provider->notifications()->count());

        $log = $tender->activities()->where('event', 'clarification.added')->sole();
        $this->assertSame('أُضيف توضيح: توضيح متطلبات الضمان الإنشائي', $log->description);
    }

    public function test_saved_even_without_applicants(): void
    {
        $tender = Tender::factory()->paused()->create();

        $this->add($tender, $this->body())->assertCreated();

        $this->assertSame(1, $tender->clarifications()->count());
    }

    public function test_confirmation_and_fields_are_required(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->add($tender, ['category' => 'legal', 'title' => '', 'body' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category', 'title', 'body', 'confirm']);
    }

    public function test_only_open_or_paused_tenders(): void
    {
        foreach (['draft', 'awarded', 'completed', 'cancelled'] as $state) {
            $this->add(Tender::factory()->{$state}()->create(), $this->body())->assertStatus(409);
        }
    }

    public function test_list_newest_first(): void
    {
        $tender = Tender::factory()->open()->create();
        $old = TenderClarification::factory()->for($tender)->create(['created_at' => now()->subDay()]);
        $new = TenderClarification::factory()->for($tender)->create(['created_at' => now()]);
        TenderClarification::factory()->create();

        $this->getJson("/api/institution/tenders/{$tender->id}/clarifications", $this->authHeaders($tender->institution->user))
            ->assertOk()
            ->assertJsonCount(2, 'data.clarifications')
            ->assertJsonPath('data.clarifications.0.id', $new->id)
            ->assertJsonPath('data.clarifications.1.id', $old->id);
    }

    public function test_no_edit_or_delete_routes(): void
    {
        $tender = Tender::factory()->open()->create();
        $clarification = TenderClarification::factory()->for($tender)->create();
        $headers = $this->authHeaders($tender->institution->user);
        $url = "/api/institution/tenders/{$tender->id}/clarifications/{$clarification->id}";

        $this->patchJson($url, ['title' => 'x'], $headers)->assertStatus(404);
        $this->deleteJson($url, [], $headers)->assertStatus(404);
    }

    public function test_another_institution_cannot_add_or_list(): void
    {
        $tender = Tender::factory()->open()->create();
        $other = Institution::factory()->create()->user;

        $this->add($tender, $this->body(), $other)->assertForbidden();
        $this->getJson("/api/institution/tenders/{$tender->id}/clarifications", $this->authHeaders($other))->assertForbidden();
    }
}
