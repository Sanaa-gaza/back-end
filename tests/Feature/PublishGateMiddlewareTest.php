<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The publish endpoint does not exist yet, so the gate is exercised on a
 * throwaway route carrying the same middleware stack it will use.
 */
class PublishGateMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'role:institution', 'approved.account', 'active.subscription'])
            ->post('/api/_test/publish', fn () => response()->json(['success' => true]));
    }

    private function publishAs(User $user)
    {
        return $this->postJson('/api/_test/publish', [], [
            'Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken,
        ]);
    }

    public function test_approved_institution_in_trial_passes(): void
    {
        $institution = Institution::factory()->approved()->inTrial()->create();

        $this->publishAs($institution->user)->assertOk();
    }

    public function test_approved_subscribed_institution_passes(): void
    {
        $institution = Institution::factory()->approved()->subscribed()->create();

        $this->publishAs($institution->user)->assertOk();
    }

    public function test_unapproved_institution_gets_account_not_approved(): void
    {
        $institution = Institution::factory()->inTrial()->create(['status' => 'pending']);

        $this->publishAs($institution->user)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'account_not_approved');
    }

    public function test_rejected_institution_gets_account_not_approved(): void
    {
        $institution = Institution::factory()->inTrial()->create(['status' => 'rejected']);

        $this->publishAs($institution->user)->assertJsonPath('code', 'account_not_approved');
    }

    public function test_expired_trial_gets_subscription_required(): void
    {
        $institution = Institution::factory()->approved()->trialExpired()->create();

        $this->publishAs($institution->user)
            ->assertForbidden()
            ->assertJsonPath('code', 'subscription_required');
    }

    public function test_expired_subscription_gets_subscription_required(): void
    {
        $institution = Institution::factory()->approved()->trialExpired()->create([
            'subscription_ends_at' => now()->subDay(),
        ]);

        $this->publishAs($institution->user)->assertJsonPath('code', 'subscription_required');
    }
}
