<?php

namespace Tests\Feature;

use App\Http\Controllers\Institution\TenderBroadcastController;
use App\Mail\TenderBroadcastMail;
use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TenderBroadcastTest extends TestCase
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
            'subject' => 'تنبيه بخصوص عطاء توريد وتركيب أنظمة طاقة شمسية',
            'body' => "نود التنويه بأن زيارة الموقع يوم الأحد.\nالرجاء الالتزام بالموعد.",
            'channels' => ['in_app', 'email'],
            ...$overrides,
        ];
    }

    private function send(Tender $tender, array $body, ?User $as = null)
    {
        return $this->postJson(
            "/api/institution/tenders/{$tender->id}/broadcasts",
            $body,
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_message_reaches_each_applicant_in_app_and_by_separate_email(): void
    {
        Mail::fake();
        $tender = Tender::factory()->open()->create();
        $a = Offer::factory()->for($tender)->create();
        $b = Offer::factory()->for($tender)->shortlisted()->create();
        $withdrawn = Offer::factory()->for($tender)->withdrawn()->create();

        $this->send($tender, $this->body())
            ->assertCreated()
            ->assertJsonPath('data.recipients_count', 2)
            ->assertJsonPath('data.channels', ['in_app', 'email']);

        foreach ([$a, $b] as $offer) {
            $notification = $offer->provider->notifications()->sole();
            $this->assertSame('tender.broadcast', $notification->type);
            $this->assertStringContainsString('تنبيه بخصوص', $notification->data['title']);

            // One message per address: nobody sees the others.
            Mail::assertSent(TenderBroadcastMail::class, fn ($mail) => $mail->hasTo($offer->provider->email)
                && count($mail->to) === 1 && $mail->cc === [] && $mail->bcc === []);
        }
        Mail::assertSentCount(2);
        Mail::assertNotSent(TenderBroadcastMail::class, fn ($mail) => $mail->hasTo($withdrawn->provider->email));
        $this->assertSame(0, $withdrawn->provider->notifications()->count());

        $this->assertDatabaseHas('tender_broadcasts', ['tender_id' => $tender->id, 'recipients_count' => 2]);
        $this->assertTrue($tender->activities()->where('event', 'broadcast.sent')->exists());
    }

    public function test_in_app_only_sends_no_email(): void
    {
        Mail::fake();
        $tender = Tender::factory()->open()->create();
        $offer = Offer::factory()->for($tender)->create();

        $this->send($tender, $this->body(['channels' => ['in_app']]))->assertCreated();

        Mail::assertNothingSent();
        $this->assertSame(1, $offer->provider->notifications()->count());
    }

    public function test_email_only_creates_no_in_app_notification(): void
    {
        Mail::fake();
        Notification::fake();
        $tender = Tender::factory()->paused()->create();
        Offer::factory()->for($tender)->create();

        $this->send($tender, $this->body(['channels' => ['email']]))->assertCreated();

        Mail::assertSentCount(1);
        Notification::assertNothingSent();
    }

    public function test_mail_body_escapes_html(): void
    {
        $tender = Tender::factory()->open()->create();
        $broadcast = $tender->broadcasts()->create([
            'created_by' => $tender->institution->user_id,
            'subject' => 'موضوع',
            'body' => '<script>alert(1)</script>',
            'channels' => ['email'],
        ]);

        (new TenderBroadcastMail($broadcast))->assertDontSeeInHtml('<script>', false);
    }

    public function test_no_applicants_is_rejected(): void
    {
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->withdrawn()->create();

        $this->send($tender, $this->body())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يوجد متقدمون لإرسال الرسالة.');

        $this->assertDatabaseCount('tender_broadcasts', 0);
    }

    public function test_validation(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->send($tender, ['subject' => str_repeat('a', 151), 'body' => '', 'channels' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject', 'body', 'channels']);

        $this->send($tender, $this->body(['channels' => ['sms']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('channels.0');
    }

    public function test_only_open_or_paused_tenders(): void
    {
        foreach (['draft', 'awarded', 'cancelled'] as $state) {
            $tender = Tender::factory()->{$state}()->create();
            Offer::factory()->for($tender)->create();

            $this->send($tender, $this->body())->assertStatus(409);
        }
    }

    public function test_another_institution_is_forbidden(): void
    {
        Notification::fake();
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->create();

        $this->send($tender, $this->body(), Institution::factory()->create()->user)->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_hourly_limit(): void
    {
        Mail::fake();
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->create();

        for ($i = 0; $i < TenderBroadcastController::MAX_PER_HOUR; $i++) {
            $this->send($tender, $this->body(['channels' => ['in_app']]))->assertCreated();
        }

        $this->send($tender, $this->body(['channels' => ['in_app']]))
            ->assertStatus(429)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('tender_broadcasts', TenderBroadcastController::MAX_PER_HOUR);
    }

    public function test_tender_details_expose_applicants_count(): void
    {
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->count(2)->create();
        Offer::factory()->for($tender)->withdrawn()->create();

        $this->getJson("/api/institution/tenders/{$tender->id}", $this->authHeaders($tender->institution->user))
            ->assertOk()
            ->assertJsonPath('data.offers_count', 3)
            ->assertJsonPath('data.applicants_count', 2);
    }
}
