<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderActivityTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function activity(Tender $tender, ?User $as = null, int $page = 1)
    {
        return $this->getJson(
            "/api/institution/tenders/{$tender->id}/activity?page={$page}",
            $this->authHeaders($as ?? $tender->institution->user)
        );
    }

    public function test_activity_is_listed_newest_first_with_its_actor(): void
    {
        $tender = Tender::factory()->open()->create();
        $actor = $tender->institution->user;

        $this->travelTo(now()->subDays(3));
        ActivityLogger::log($tender, $actor, 'tender.published', 'تم نشر العطاء بنجاح');
        $this->travelBack();
        ActivityLogger::log($tender, $actor, 'deadline.extended', 'تم تمديد الموعد النهائي لمدة 3 أيام');
        ActivityLogger::log(Tender::factory()->create(), null, 'tender.published', 'نشاط مناقصة أخرى');

        $this->activity($tender)
            ->assertOk()
            ->assertJsonCount(2, 'data.activities')
            ->assertJsonPath('data.activities.0.event', 'deadline.extended')
            ->assertJsonPath('data.activities.0.description', 'تم تمديد الموعد النهائي لمدة 3 أيام')
            ->assertJsonPath('data.activities.0.actor.id', $actor->id)
            ->assertJsonPath('data.activities.1.event', 'tender.published')
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_system_entries_have_no_actor(): void
    {
        $tender = Tender::factory()->open()->create();
        ActivityLogger::log($tender, null, 'offer.received', 'تم استلام عرض جديد');

        $this->activity($tender)->assertJsonPath('data.activities.0.actor', null);
    }

    public function test_activity_is_paginated_by_twenty(): void
    {
        $tender = Tender::factory()->open()->create();
        for ($i = 0; $i < 22; $i++) {
            ActivityLogger::log($tender, null, 'offer.received', 'تم استلام عرض جديد');
        }

        $this->activity($tender)->assertJsonCount(20, 'data.activities')->assertJsonPath('data.meta.last_page', 2);
        $this->activity($tender, page: 2)->assertJsonCount(2, 'data.activities');
    }

    public function test_another_institution_cannot_view_activity(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->activity($tender, Institution::factory()->create()->user)->assertForbidden();
    }

    public function test_guest_cannot_view_activity(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->getJson("/api/institution/tenders/{$tender->id}/activity")->assertUnauthorized();
    }
}
