<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Offer;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditPublishedTenderTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function edit(Tender $tender, array $body, ?User $as = null)
    {
        return $this->patchJson("/api/institution/tenders/{$tender->id}", $body, $this->authHeaders($as ?? $tender->institution->user));
    }

    public function test_title_budget_and_deadline_are_edited_with_a_logged_reason(): void
    {
        $tender = Tender::factory()->open()->create(['title' => 'ترميم مدرسة', 'estimated_budget' => 100000]);
        $deadline = now()->addDays(14)->startOfMinute();

        $this->edit($tender, [
            'title' => 'ترميم مدرسة في خان يونس',
            'estimated_budget' => 150000,
            'offers_deadline' => $deadline->toDateTimeString(),
            'reason' => 'تحديث الميزانية بعد دراسة الموقع',
        ])->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.title', 'ترميم مدرسة في خان يونس')
            ->assertJsonPath('data.estimated_budget', 150000);

        $log = $tender->activities()->where('event', 'tender.edited')->sole();
        $this->assertSame('تم تعديل العطاء: تحديث الميزانية بعد دراسة الموقع', $log->description);
        $this->assertSame('ترميم مدرسة', $log->properties['changes']['title']['old']);
        $this->assertArrayHasKey('estimated_budget', $log->properties['changes']);
    }

    public function test_paused_tender_can_be_edited_too(): void
    {
        $tender = Tender::factory()->paused()->create();

        $this->edit($tender, ['title' => 'عنوان معدل', 'reason' => 'تصحيح العنوان'])->assertOk();
    }

    public function test_reason_is_required(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->edit($tender, ['title' => 'عنوان معدل'])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_reason_alone_is_not_an_edit(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->edit($tender, ['reason' => 'بدون تعديل'])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_fields_outside_the_edit_modal_are_ignored(): void
    {
        $tender = Tender::factory()->open()->create();
        $areaId = $tender->area_id;

        $this->edit($tender, ['title' => 'عنوان معدل', 'area_id' => 999, 'status' => 'completed', 'reason' => 'تصحيح'])->assertOk();

        $this->assertSame($areaId, $tender->fresh()->area_id);
        $this->assertSame('open', $tender->fresh()->status);
    }

    public function test_scope_can_change_before_the_first_offer(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->edit($tender, ['scope_of_work' => 'نطاق جديد', 'reason' => 'توضيح النطاق'])
            ->assertOk()
            ->assertJsonPath('data.scope_of_work', 'نطاق جديد');
    }

    public function test_scope_requirements_and_category_are_locked_after_the_first_offer(): void
    {
        $tender = Tender::factory()->open()->create();
        Offer::factory()->for($tender)->create();

        $this->edit($tender, [
            'scope_of_work' => 'نطاق جديد',
            'qualification_requirements' => 'متطلبات جديدة',
            'category_id' => $tender->category_id,
            'reason' => 'تعديل',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['scope_of_work', 'qualification_requirements', 'category_id']);
    }

    public function test_deadline_cannot_be_brought_forward_once_offers_exist(): void
    {
        $tender = Tender::factory()->open()->create(['offers_deadline' => now()->addDays(10)]);
        Offer::factory()->for($tender)->create();

        $this->edit($tender, ['offers_deadline' => now()->addDays(5)->toDateTimeString(), 'reason' => 'تقديم الموعد'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('offers_deadline');
    }

    public function test_deadline_can_be_brought_forward_while_no_offers_exist(): void
    {
        $tender = Tender::factory()->open()->create(['offers_deadline' => now()->addDays(10)]);

        $this->edit($tender, ['offers_deadline' => now()->addDays(5)->toDateTimeString(), 'reason' => 'تقديم الموعد'])
            ->assertOk();
    }

    public function test_cancelled_tender_cannot_be_edited(): void
    {
        $tender = Tender::factory()->cancelled()->create();

        $this->edit($tender, ['title' => 'عنوان', 'reason' => 'سبب'])->assertStatus(409);
    }

    public function test_another_institution_cannot_edit(): void
    {
        $tender = Tender::factory()->open()->create();

        $this->edit($tender, ['title' => 'اختراق', 'reason' => 'سبب'], Institution::factory()->create()->user)
            ->assertForbidden();
    }
}
