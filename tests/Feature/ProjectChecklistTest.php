<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectChecklistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PUT /api/institution/projects/{project}/checklist/{item} (21.png, S3-10). */
class ProjectChecklistTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function set(Project $project, string $item, mixed $checked, ?User $as = null)
    {
        return $this->putJson(
            "/api/institution/projects/{$project->id}/checklist/{$item}",
            ['checked' => $checked],
            $this->authHeaders($as ?? $project->institution->user),
        );
    }

    public function test_ticking_records_who_and_when(): void
    {
        $project = Project::factory()->create();
        $user = $project->institution->user;

        $this->set($project, 'site_handover_report', true)->assertOk()
            ->assertJsonPath('data.phase', 'start')
            ->assertJsonPath('data.checklist.done', 1)
            ->assertJsonPath('data.checklist.items.1.key', 'site_handover_report')
            ->assertJsonPath('data.checklist.items.1.checked', true)
            ->assertJsonPath('data.checklist.items.1.checked_by.id', $user->id);

        $this->assertDatabaseHas('project_checklist_items', [
            'project_id' => $project->id,
            'phase' => 'start',
            'item_key' => 'site_handover_report',
            'checked_by' => $user->id,
        ]);
    }

    public function test_ticking_twice_keeps_the_first_time(): void
    {
        $project = Project::factory()->create();
        $row = ProjectChecklistItem::factory()->for($project)->create(['checked_at' => now()->subDays(3)]);

        $this->set($project, 'team_attendance', true)->assertOk();

        $this->assertTrue($row->fresh()->checked_at->isSameDay(now()->subDays(3)));
        $this->assertSame(1, ProjectChecklistItem::count());
    }

    public function test_unticking_clears_who_and_when(): void
    {
        $project = Project::factory()->create();
        ProjectChecklistItem::factory()->for($project)->create();

        $this->set($project, 'team_attendance', false)->assertOk()
            ->assertJsonPath('data.checklist.done', 0)
            ->assertJsonPath('data.checklist.items.0.checked_by', null);

        $this->assertDatabaseHas('project_checklist_items', ['item_key' => 'team_attendance', 'checked_at' => null, 'checked_by' => null]);
    }

    public function test_all_five_ticked_completes_the_checklist(): void
    {
        $project = Project::factory()->create();

        foreach (array_keys(config('projects.start_checklist')) as $item) {
            $response = $this->set($project, $item, true)->assertOk();
        }

        $response->assertJsonPath('data.checklist.done', 5)->assertJsonPath('data.checklist.is_complete', true);
    }

    public function test_start_checklist_is_locked_after_start(): void
    {
        $project = Project::factory()->executing()->create();

        $this->set($project, 'team_attendance', true)->assertStatus(409);
        $this->assertSame(0, ProjectChecklistItem::count());
    }

    public function test_handover_items_are_editable_only_in_delivery(): void
    {
        $pending = Project::factory()->create();
        $this->set($pending, 'contract_works_done', true)->assertStatus(409);

        $delivery = Project::factory()->delivery()->create();
        $this->set($delivery, 'contract_works_done', true)->assertOk()
            ->assertJsonPath('data.phase', 'handover')
            ->assertJsonCount(6, 'data.checklist.items')
            ->assertJsonPath('data.checklist.done', 1);
    }

    public function test_unknown_item_is_not_found(): void
    {
        $project = Project::factory()->create();

        $this->set($project, 'no_such_item', true)->assertNotFound();
    }

    public function test_checked_must_be_boolean(): void
    {
        $project = Project::factory()->create();

        $this->set($project, 'team_attendance', 'maybe')->assertStatus(422)->assertJsonValidationErrors('checked');
    }

    public function test_another_institution_is_forbidden(): void
    {
        $project = Project::factory()->create();
        $other = Project::factory()->create()->institution->user;

        $this->set($project, 'team_attendance', true, $other)->assertForbidden();
        $this->assertSame(0, ProjectChecklistItem::count());
    }
}
