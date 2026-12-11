<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Project;
use App\Models\ProjectHandover;
use App\Models\ProjectStartRequest;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/institution/projects — "المشاريع الجارية" (20.png, S3-09). */
class ProjectListTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function list(Institution $institution, string $query = '')
    {
        return $this->getJson('/api/institution/projects'.$query, $this->authHeaders($institution->user));
    }

    private function projectFor(Institution $institution, string $state = 'pending', array $attributes = []): Project
    {
        return Project::factory()->{$state}()->create(['institution_id' => $institution->id, ...$attributes]);
    }

    public function test_lists_only_own_projects_with_tab_counts(): void
    {
        $institution = Institution::factory()->create();
        $this->projectFor($institution, 'pending');
        $this->projectFor($institution, 'executing');
        $this->projectFor($institution, 'delivery');
        $this->projectFor($institution, 'completed');
        Project::factory()->create(); // another institution

        $this->list($institution)->assertOk()
            ->assertJsonCount(4, 'data.projects')
            ->assertJsonPath('data.meta.total', 4)
            ->assertJsonPath('data.meta.counts', ['all' => 4, 'executing' => 2, 'pending' => 1, 'completed' => 1]);
    }

    public function test_executing_tab_includes_delivery(): void
    {
        $institution = Institution::factory()->create();
        $this->projectFor($institution, 'pending');
        $executing = $this->projectFor($institution, 'executing');
        $delivery = $this->projectFor($institution, 'delivery');

        $ids = collect($this->list($institution, '?status=executing')->assertOk()->json('data.projects'))->pluck('id');

        $this->assertEqualsCanonicalizing([$executing->id, $delivery->id], $ids->all());
    }

    public function test_search_by_title_or_reference_keeps_counts_in_sync(): void
    {
        $institution = Institution::factory()->create();
        $school = $this->projectFor($institution, 'executing', ['title' => 'ترميم مدرسة خان يونس']);
        $this->projectFor($institution, 'pending', ['title' => 'بناء عيادة']);

        $this->list($institution, '?search=مدرسة')->assertOk()
            ->assertJsonCount(1, 'data.projects')
            ->assertJsonPath('data.projects.0.id', $school->id)
            ->assertJsonPath('data.meta.counts.all', 1);

        $this->list($institution, '?search='.$school->reference_number)->assertOk()
            ->assertJsonPath('data.projects.0.id', $school->id);
    }

    public function test_card_has_progress_from_tasks_provider_and_value(): void
    {
        $institution = Institution::factory()->create();
        $project = $this->projectFor($institution, 'executing', ['contract_value' => 11200]);
        ProjectTask::factory()->count(3)->done()->for($project)->create();
        ProjectTask::factory()->for($project)->create();

        $this->list($institution)->assertOk()
            ->assertJsonPath('data.projects.0.progress_percent', 75)
            ->assertJsonPath('data.projects.0.tasks', ['done' => 3, 'total' => 4])
            ->assertJsonPath('data.projects.0.contract_value', 11200)
            ->assertJsonPath('data.projects.0.provider.id', $project->provider_id)
            ->assertJsonPath('data.projects.0.expected_end_date', $project->expected_end_date->toDateString())
            ->assertJsonPath('data.projects.0.needs_review', false);
    }

    public function test_progress_is_zero_without_tasks(): void
    {
        $institution = Institution::factory()->create();
        $this->projectFor($institution, 'pending');

        $this->list($institution)->assertOk()
            ->assertJsonPath('data.projects.0.progress_percent', 0)
            ->assertJsonPath('data.projects.0.tasks', ['done' => 0, 'total' => 0]);
    }

    public function test_needs_review_when_provider_waits_for_the_institution(): void
    {
        $institution = Institution::factory()->create();
        $awaitingStart = $this->projectFor($institution, 'pending');
        ProjectStartRequest::factory()->for($awaitingStart)->create();
        $sentBack = $this->projectFor($institution, 'pending');
        ProjectStartRequest::factory()->changesRequested()->for($sentBack)->create();
        $awaitingHandover = $this->projectFor($institution, 'delivery');
        ProjectHandover::factory()->for($awaitingHandover)->create();

        $flags = collect($this->list($institution)->assertOk()->json('data.projects'))->pluck('needs_review', 'id');

        $this->assertTrue($flags[$awaitingStart->id]);
        $this->assertFalse($flags[$sentBack->id]);
        $this->assertTrue($flags[$awaitingHandover->id]);
    }

    public function test_invalid_tab_is_rejected(): void
    {
        $institution = Institution::factory()->create();

        $this->list($institution, '?status=delivery')->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_other_roles_are_forbidden(): void
    {
        $craftsman = User::factory()->create(['role' => 'craftsman']);

        $this->getJson('/api/institution/projects', $this->authHeaders($craftsman))->assertForbidden();
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson('/api/institution/projects')->assertUnauthorized();
    }
}
