<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use App\Notifications\TenderDeadlineExtended;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Events from S3-04 and S3-22 that notify someone. */
class TenderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    public function test_extending_the_deadline_notifies_applicants_but_not_withdrawn_ones(): void
    {
        Notification::fake();
        $tender = Tender::factory()->open()->create();
        $live = Offer::factory()->for($tender)->create();
        $rejected = Offer::factory()->for($tender)->rejected()->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->postJson(
            "/api/institution/tenders/{$tender->id}/extend-deadline",
            ['offers_deadline' => $tender->offers_deadline->copy()->addDays(3)->toDateTimeString()],
            $this->authHeaders($tender->institution->user)
        )->assertOk();

        Notification::assertSentTo([$live->provider, $rejected->provider], TenderDeadlineExtended::class);
        Notification::assertNotSentTo($withdrawn->provider, TenderDeadlineExtended::class);
        Notification::assertNotSentTo($tender->institution->user, TenderDeadlineExtended::class);
    }

    public function test_cancelling_stores_a_notification_for_each_applicant(): void
    {
        $tender = Tender::factory()->open()->create();
        $offer = Offer::factory()->for($tender)->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->postJson(
            "/api/institution/tenders/{$tender->id}/cancel",
            ['reason' => 'تغيّر نطاق المشروع'],
            $this->authHeaders($tender->institution->user)
        )->assertOk();

        $notification = $offer->provider->notifications()->sole();
        $this->assertSame('tender.cancelled', $notification->type);
        $this->assertSame('tenders', $notification->data['category']);
        $this->assertStringContainsString('تغيّر نطاق المشروع', $notification->data['body']);
        $this->assertSame('/dashboard/provider/tenders/'.$tender->id, $notification->data['action_url']);

        $this->assertSame(0, $withdrawn->provider->notifications()->count());
    }

    public function test_failed_transition_sends_nothing(): void
    {
        Notification::fake();
        $tender = Tender::factory()->awarded()->create();
        Offer::factory()->for($tender)->create();

        $this->postJson(
            "/api/institution/tenders/{$tender->id}/cancel",
            ['reason' => 'سبب'],
            $this->authHeaders($tender->institution->user)
        )->assertStatus(409);

        Notification::assertNothingSent();
    }

    public function test_admin_activation_notifies_the_institution(): void
    {
        $institution = Institution::factory()->approved()->trialExpired()->create();

        $this->postJson(
            "/api/admin/institutions/{$institution->id}/subscription",
            ['months' => 3],
            $this->authHeaders(User::factory()->create(['role' => 'admin']))
        )->assertOk();

        $notification = $institution->user->notifications()->sole();
        $this->assertSame('subscription.activated', $notification->type);
        $this->assertSame('financial', $notification->data['category']);
        $this->assertStringContainsString($institution->fresh()->subscription_ends_at->format('Y-m-d'), $notification->data['body']);
    }
}
