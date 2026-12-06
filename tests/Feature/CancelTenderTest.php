<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelTenderTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function cancel(Tender $tender, array $body = ['reason' => 'تغيّر نطاق المشروع'], ?User $as = null)
    {
        return $this->postJson("/api/institution/tenders/{$tender->id}/cancel", $body, $this->authHeaders($as ?? $tender->institution->user));
    }

    public function test_open_tender_is_cancelled_and_live_offers_are_rejected(): void
    {
        $tender = Tender::factory()->open()->create();
        $new = Offer::factory()->for($tender)->create();
        $shortlisted = Offer::factory()->for($tender)->shortlisted()->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->cancel($tender)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.is_accepting_offers', false);

        $tender->refresh();
        $this->assertSame('تغيّر نطاق المشروع', $tender->cancellation_reason);
        $this->assertNotNull($tender->cancelled_at);

        foreach ([$new, $shortlisted] as $offer) {
            $offer->refresh();
            $this->assertSame('rejected', $offer->status);
            $this->assertSame('تم إلغاء المناقصة', $offer->rejection_reason);
        }
        $this->assertSame('withdrawn', $withdrawn->fresh()->status);

        $log = $tender->activities()->where('event', 'tender.cancelled')->sole();
        $this->assertSame(2, $log->properties['rejected_offers']);
    }

    public function test_draft_and_paused_tenders_can_be_cancelled(): void
    {
        $this->cancel(Tender::factory()->draft()->create())->assertOk();
        $this->cancel(Tender::factory()->paused()->create())->assertOk();
    }

    public function test_reason_is_required(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->cancel($tender, [])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame('open', $tender->fresh()->status);
    }

    public function test_awarded_completed_and_cancelled_tenders_cannot_be_cancelled(): void
    {
        foreach (['awarded', 'completed', 'cancelled'] as $state) {
            $this->cancel(Tender::factory()->{$state}()->create())->assertStatus(409);
        }
    }

    public function test_another_institution_cannot_cancel(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->cancel($tender, ['reason' => 'اختراق'], Institution::factory()->create()->user)->assertForbidden();
        $this->assertSame('open', $tender->fresh()->status);
    }

    public function test_guest_cannot_cancel(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->postJson("/api/institution/tenders/{$tender->id}/cancel", ['reason' => 'x'])->assertUnauthorized();
    }
}
