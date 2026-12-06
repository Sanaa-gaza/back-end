<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActivateSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function activate(Institution $institution, array $body, ?User $as = null)
    {
        $as ??= User::factory()->create(['role' => 'admin']);

        return $this->postJson(
            "/api/admin/institutions/{$institution->id}/subscription",
            $body,
            $this->authHeaders($as)
        );
    }

    public function test_admin_activates_a_subscription_for_an_expired_institution(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->create(['role' => 'admin']);
        $institution = Institution::factory()->approved()->trialExpired()->create();

        $this->activate($institution, ['months' => 3, 'note' => 'تحويل بنكي — إيصال 1042'], $admin)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.can_publish', true)
            ->assertJsonCount(1, 'data.history');

        $this->assertTrue($institution->fresh()->subscription_ends_at->equalTo(now()->addMonths(3)));
        $this->assertDatabaseHas('subscription_activations', [
            'institution_id' => $institution->id,
            'admin_id' => $admin->id,
            'months' => 3,
            'note' => 'تحويل بنكي — إيصال 1042',
        ]);
    }

    public function test_early_renewal_extends_from_the_current_end_without_losing_days(): void
    {
        $this->freezeSecond();
        $institution = Institution::factory()->approved()->create([
            'subscription_ends_at' => now()->addDays(10),
        ]);

        $this->activate($institution, ['months' => 1])->assertOk();

        $this->assertTrue(
            $institution->fresh()->subscription_ends_at->equalTo(now()->addDays(10)->addMonth())
        );
    }

    public function test_months_must_be_between_one_and_twelve(): void
    {
        $institution = Institution::factory()->create();

        foreach ([null, 0, 13, 'abc'] as $months) {
            $this->activate($institution, ['months' => $months])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('months');
        }

        $this->assertDatabaseCount('subscription_activations', 0);
    }

    public function test_unknown_institution_returns_404(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->postJson('/api/admin/institutions/999/subscription', ['months' => 1], $this->authHeaders($admin))
            ->assertNotFound();
    }

    public function test_guest_cannot_activate_a_subscription(): void
    {
        $institution = Institution::factory()->create();

        $this->postJson("/api/admin/institutions/{$institution->id}/subscription", ['months' => 1])
            ->assertUnauthorized();
    }

    public function test_institution_cannot_activate_its_own_subscription(): void
    {
        $institution = Institution::factory()->approved()->trialExpired()->create();

        $this->activate($institution, ['months' => 12], $institution->user)->assertForbidden();

        $this->assertNull($institution->fresh()->subscription_ends_at);
    }
}
