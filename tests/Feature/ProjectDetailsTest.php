<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectChecklistItem;
use App\Models\ProjectHandover;
use App\Models\ProjectStartRequest;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/projects/{project} — the project page (21.png, S3-10). */
class ProjectDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function show(Project $project, ?User $as = null)
    {
        return $this->getJson("/api/institution/projects/{$project->id}", $this->authHeaders($as ?? $project->institution->user));
    }

    private function stage($response, string $key): array
    {
        return collect($response->json('data.stages'))->firstWhere('key', $key);
    }

    public function test_pending_project_page_with_start_request_and_checklist(): void
    {
        $project = Project::factory()->create();
        $request = ProjectStartRequest::factory()->for($project)->create(['proposed_start_date' => '2026-12-20']);
        ProjectChecklistItem::factory()->for($project)->create(['item_key' => 'team_attendance']);
        ProjectChecklistItem::factory()->for($project)->create(['item_key' => 'kickoff_meeting']);

        $response = $this->show($project)->assertOk()
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonPath('data.reference_number', $project->reference_number)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.tender.id', $project->tender_id)
            ->assertJsonPath('data.duration_days', $project->duration_days)
            ->assertJsonPath('data.provider.id', $project->provider_id)
            ->assertJsonCount(4, 'data.stages')
            ->assertJsonPath('data.current_stage', 'started')
            ->assertJsonPath('data.needs_review', true)
            ->assertJsonPath('data.start_request.id', $request->id)
            ->assertJsonPath('data.start_request.status', 'pending')
            ->assertJsonPath('data.start_request.proposed_start_date', '2026-12-20')
            ->assertJsonCount(5, 'data.start_checklist.items')
            ->assertJsonPath('data.start_checklist.done', 2)
            ->assertJsonPath('data.start_checklist.total', 5)
            ->assertJsonPath('data.start_checklist.is_complete', false)
            ->assertJsonPath('data.start_checklist.can_edit', true)
            ->assertJsonPath('data.start_checklist.items.0.key', 'team_attendance')
            ->assertJsonPath('data.start_checklist.items.0.checked', true)
            ->assertJsonPath('data.start_checklist.items.0.checked_by.id', $project->institution->user_id)
            ->assertJsonPath('data.start_checklist.items.1.checked', false)
            ->assertJsonPath('data.start_checklist.items.1.checked_by', null);

        $this->assertTrue($this->stage($response, 'accepted')['done']);
        $this->assertNotNull($this->stage($response, 'accepted')['date']);
        $this->assertFalse($this->stage($response, 'started')['done']);
    }

    public function test_stepper_and_progress_while_executing(): void
    {
        $project = Project::factory()->executing()->create();
        ProjectTask::factory()->done()->for($project)->create();
        ProjectTask::factory()->for($project)->create();

        $response = $this->show($project)->assertOk()
            ->assertJsonPath('data.current_stage', 'executing')
            ->assertJsonPath('data.progress_percent', 50)
            ->assertJsonPath('data.start_request', null)
            ->assertJsonPath('data.start_checklist.can_edit', false);

        $this->assertTrue($this->stage($response, 'started')['done']);
        $this->assertFalse($this->stage($response, 'executing')['done']);
    }

    public function test_stepper_in_delivery_uses_handover_date(): void
    {
        $handover = ProjectHandover::factory()->create(['submitted_at' => '2026-12-01 10:00:00']);

        $response = $this->show($handover->project)->assertOk()
            ->assertJsonPath('data.current_stage', 'delivered')
            ->assertJsonPath('data.needs_review', true);

        $this->assertTrue($this->stage($response, 'executing')['done']);
        $this->assertStringStartsWith('2026-12-01', $this->stage($response, 'executing')['date']);
        $this->assertFalse($this->stage($response, 'delivered')['done']);
    }

    public function test_completed_project_has_every_stage_done(): void
    {
        $project = Project::factory()->completed()->create();

        $response = $this->show($project)->assertOk()->assertJsonPath('data.current_stage', 'delivered');

        $this->assertTrue(collect($response->json('data.stages'))->every(fn ($s) => $s['done']));
    }

    public function test_another_institution_is_forbidden(): void
    {
        $project = Project::factory()->create();
        $other = Project::factory()->create()->institution->user;

        $this->show($project, $other)->assertForbidden();
    }

    public function test_unknown_project_is_not_found(): void
    {
        $user = Project::factory()->create()->institution->user;

        $this->getJson('/api/institution/projects/999999', $this->authHeaders($user))->assertNotFound();
    }
}
