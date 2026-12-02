<?php

namespace Tests\Feature;

use App\Models\Craftsman;
use App\Models\Institution;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstitutionSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function getSubscription(Institution $institution)
    {
        return $this->getJson('/api/institution/subscription', $this->authHeaders($institution->user));
    }

    public function test_approved_institution_in_trial_can_publish(): void
    {
        $institution = Institution::factory()->approved()->inTrial()->create();

        $this->getSubscription($institution)
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => [
                'status', 'trial_ends_at', 'trial_days_total', 'subscription_ends_at',
                'days_left', 'can_publish', 'publish_blocked_reason', 'published_this_month', 'history',
            ], 'message'])
            ->assertJsonPath('data.status', 'trial')
            ->assertJsonPath('data.trial_days_total', 30)
            ->assertJsonPath('data.days_left', 10)
            ->assertJsonPath('data.can_publish', true)
            ->assertJsonPath('data.publish_blocked_reason', null);
    }

    public function test_expired_trial_without_subscription_cannot_publish(): void
    {
        $institution = Institution::factory()->approved()->trialExpired()->create();

        $this->getSubscription($institution)
            ->assertOk()
            ->assertJsonPath('data.status', 'expired')
            ->assertJsonPath('data.days_left', 0)
            ->assertJsonPath('data.can_publish', false)
            ->assertJsonPath('data.publish_blocked_reason', 'subscription_required');
    }

    public function test_subscribed_institution_is_active(): void
    {
        $institution = Institution::factory()->approved()->subscribed()->create();

        $this->getSubscription($institution)
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.can_publish', true);
    }

    public function test_unapproved_institution_is_blocked_for_verification_first(): void
    {
        // Even with an expired trial, the verification reason wins.
        $institution = Institution::factory()->trialExpired()->create(['status' => 'pending']);

        $this->getSubscription($institution)
            ->assertOk()
            ->assertJsonPath('data.can_publish', false)
            ->assertJsonPath('data.publish_blocked_reason', 'account_not_approved');
    }

    public function test_published_this_month_counts_only_this_months_tenders(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10));
        $institution = Institution::factory()->approved()->create();

        Tender::factory()->count(2)->for($institution)->create(['published_at' => now()->subDay()]);
        Tender::factory()->for($institution)->create(['published_at' => now()->subMonths(2)]);
        Tender::factory()->for($institution)->draft()->create();

        $this->getSubscription($institution)->assertJsonPath('data.published_this_month', 2);
    }

    public function test_guest_cannot_view_subscription(): void
    {
        $this->getJson('/api/institution/subscription')->assertUnauthorized();
    }

    public function test_other_roles_cannot_view_institution_subscription(): void
    {
        $craftsman = Craftsman::factory()->create(['status' => 'approved']);

        $this->getJson('/api/institution/subscription', $this->authHeaders($craftsman->user))
            ->assertForbidden();
    }

    public function test_suspended_institution_cannot_view_subscription(): void
    {
        $institution = Institution::factory()->approved()->create();
        // status is deliberately not fillable on User.
        $institution->user->forceFill(['status' => 'suspended'])->save();

        $this->getSubscription($institution)->assertForbidden();
    }
}
