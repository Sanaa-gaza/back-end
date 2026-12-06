<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderPauseResumeTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function act(string $action, Tender $tender, ?User $as = null)
    {
        return $this->postJson("/api/institution/tenders/{$tender->id}/{$action}", [], $this->authHeaders($as ?? $tender->institution->user));
    }

    public function test_open_tender_is_paused_and_stops_accepting_offers(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->act('pause', $tender)
            ->assertOk()
            ->assertJsonPath('data.status', 'paused')
            ->assertJsonPath('data.is_accepting_offers', false);

        $this->assertDatabaseHas('activity_logs', ['subject_id' => $tender->id, 'event' => 'tender.paused']);
    }

    public function test_paused_tender_is_resumed(): void
    {
        $tender = Tender::factory()->paused()->create(['offers_deadline' => now()->addDays(3)]);

        $this->act('resume', $tender)
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.is_accepting_offers', true);

        $this->assertDatabaseHas('activity_logs', ['subject_id' => $tender->id, 'event' => 'tender.resumed']);
    }

    public function test_resume_after_the_deadline_requires_extending_first(): void
    {
        $tender = Tender::factory()->paused()->create(['offers_deadline' => now()->subHour()]);

        $this->act('resume', $tender)->assertStatus(409)->assertJsonPath('success', false);

        $this->assertSame('paused', $tender->fresh()->status);
    }

    public function test_only_open_tenders_can_be_paused(): void
    {
        foreach (['paused', 'draft', 'awarded', 'cancelled'] as $state) {
            $this->act('pause', Tender::factory()->{$state}()->create())->assertStatus(409);
        }
    }

    public function test_only_paused_tenders_can_be_resumed(): void
    {
        foreach (['open', 'draft', 'completed'] as $state) {
            $this->act('resume', Tender::factory()->{$state}()->create())->assertStatus(409);
        }
    }

    public function test_another_institution_cannot_pause(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->act('pause', $tender, Institution::factory()->create()->user)->assertForbidden();
        $this->assertSame('open', $tender->fresh()->status);
    }

    public function test_guest_cannot_pause(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->postJson("/api/institution/tenders/{$tender->id}/pause")->assertUnauthorized();
    }
}
