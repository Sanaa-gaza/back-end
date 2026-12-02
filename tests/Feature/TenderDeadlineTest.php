<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderDeadlineTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function extend(Tender $tender, $deadline, ?User $as = null)
    {
        return $this->postJson(
            "/api/institution/tenders/{$tender->id}/extend-deadline",
            ['offers_deadline' => $deadline],
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_deadline_is_extended_and_logged_in_days(): void
    {
        $this->freezeSecond();
        $tender = Tender::factory()->open()->create(['offers_deadline' => now()->addDays(2)]);

        $this->extend($tender, now()->addDays(5)->toDateTimeString())
            ->assertOk()
            ->assertJsonPath('data.is_accepting_offers', true);

        $this->assertTrue($tender->fresh()->offers_deadline->equalTo(now()->addDays(5)));
        $this->assertDatabaseHas('activity_logs', [
            'subject_id' => $tender->id,
            'event' => 'deadline.extended',
            'description' => 'تم تمديد الموعد النهائي لمدة 3 أيام',
        ]);
    }

    public function test_paused_tender_past_its_deadline_can_be_extended(): void
    {
        $tender = Tender::factory()->paused()->create(['offers_deadline' => now()->subDay()]);

        $this->extend($tender, now()->addDays(3)->toDateTimeString())->assertOk();
    }

    public function test_new_deadline_must_be_after_the_current_one(): void
    {
        $tender = Tender::factory()->open()->create(['offers_deadline' => now()->addDays(5)]);

        $this->extend($tender, now()->addDays(3)->toDateTimeString())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('offers_deadline');
    }

    public function test_new_deadline_must_be_at_least_an_hour_away(): void
    {
        $tender = Tender::factory()->pastDeadline()->create();

        $this->extend($tender, now()->addMinutes(20)->toDateTimeString())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('offers_deadline');
    }

    public function test_awarded_tender_deadline_cannot_be_extended(): void
    {
        $tender = Tender::factory()->awarded()->create();

        $this->extend($tender, now()->addDays(30)->toDateTimeString())->assertStatus(409);
    }

    public function test_another_institution_cannot_extend(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->extend($tender, now()->addDays(30)->toDateTimeString(), Institution::factory()->create()->user)
            ->assertForbidden();
    }

    public function test_guest_cannot_extend(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->postJson("/api/institution/tenders/{$tender->id}/extend-deadline", ['offers_deadline' => now()->addDays(30)])
            ->assertUnauthorized();
    }
}
