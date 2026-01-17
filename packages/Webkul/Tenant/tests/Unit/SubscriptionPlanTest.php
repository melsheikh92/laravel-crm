<?php

namespace Webkul\Tenant\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\Tenant;

class SubscriptionPlanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a subscription plan can be created.
     */
    public function test_subscription_plan_can_be_created()
    {
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Basic Plan',
            'code' => 'basic',
            'price' => 29.00,
        ]);

        $this->assertDatabaseHas('subscription_plans', [
            'name' => 'Basic Plan',
            'code' => 'basic',
            'price' => 29.00,
        ]);
    }

    /**
     * Test active scope.
     */
    public function test_active_scope()
    {
        SubscriptionPlan::factory()->create(['is_active' => true]);
        SubscriptionPlan::factory()->create(['is_active' => false]);
        SubscriptionPlan::factory()->create(['is_active' => true]);

        $activePlans = SubscriptionPlan::active()->get();

        $this->assertCount(2, $activePlans);
        $activePlans->each(function ($plan) {
            $this->assertTrue($plan->is_active);
        });
    }

    /**
     * Test withBillingInterval scope.
     */
    public function test_with_billing_interval_scope()
    {
        SubscriptionPlan::factory()->monthly()->create();
        SubscriptionPlan::factory()->yearly()->create();
        SubscriptionPlan::factory()->monthly()->create();

        $monthlyPlans = SubscriptionPlan::withBillingInterval('monthly')->get();

        $this->assertCount(2, $monthlyPlans);
        $monthlyPlans->each(function ($plan) {
            $this->assertEquals('monthly', $plan->billing_interval);
        });
    }

    /**
     * Test subscriptions relationship.
     */
    public function test_subscriptions_relationship()
    {
        $plan = SubscriptionPlan::factory()->create();
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $subscription1 = TenantSubscription::factory()->create([
            'plan_id' => $plan->id,
            'tenant_id' => $tenant1->id,
        ]);
        $subscription2 = TenantSubscription::factory()->create([
            'plan_id' => $plan->id,
            'tenant_id' => $tenant2->id,
        ]);

        $subscriptions = $plan->subscriptions;

        $this->assertCount(2, $subscriptions);
        $this->assertTrue($subscriptions->contains($subscription1));
        $this->assertTrue($subscriptions->contains($subscription2));
    }

    /**
     * Test hasLimit method.
     */
    public function test_has_limit_method()
    {
        $plan = SubscriptionPlan::factory()->create([
            'max_users' => 100,
            'max_contacts' => null, // Unlimited
        ]);

        $this->assertTrue($plan->hasLimit('users'));
        $this->assertFalse($plan->hasLimit('contacts')); // null means unlimited
    }

    /**
     * Test getLimit method.
     */
    public function test_get_limit_method()
    {
        $plan = SubscriptionPlan::factory()->create([
            'max_users' => 100,
            'max_contacts' => null,
        ]);

        $this->assertEquals(100, $plan->getLimit('users'));
        $this->assertNull($plan->getLimit('contacts'));
    }

    /**
     * Test hasFeature method.
     */
    public function test_has_feature_method()
    {
        $plan = SubscriptionPlan::factory()->create([
            'features' => ['leads', 'contacts', 'activities'],
        ]);

        $this->assertTrue($plan->hasFeature('leads'));
        $this->assertTrue($plan->hasFeature('contacts'));
        $this->assertFalse($plan->hasFeature('reports'));
    }

    /**
     * Test getDisplayPrice method.
     */
    public function test_get_display_price_method()
    {
        $plan = SubscriptionPlan::factory()->create([
            'price' => 29.99,
            'currency' => 'USD',
        ]);

        $displayPrice = $plan->getDisplayPrice();

        $this->assertEquals('29.99 USD', $displayPrice);
    }

    /**
     * Test getBillingIntervalLabel method.
     */
    public function test_get_billing_interval_label_method()
    {
        $monthlyPlan = SubscriptionPlan::factory()->monthly()->create();
        $quarterlyPlan = SubscriptionPlan::factory()->create(['billing_interval' => 'quarterly']);
        $yearlyPlan = SubscriptionPlan::factory()->yearly()->create();
        $customPlan = SubscriptionPlan::factory()->create(['billing_interval' => 'custom']);

        $this->assertEquals('Monthly', $monthlyPlan->getBillingIntervalLabel());
        $this->assertEquals('Quarterly', $quarterlyPlan->getBillingIntervalLabel());
        $this->assertEquals('Yearly', $yearlyPlan->getBillingIntervalLabel());
        $this->assertEquals('custom', $customPlan->getBillingIntervalLabel());
    }

    /**
     * Test getTrialPeriodLabel method.
     */
    public function test_get_trial_period_label_method()
    {
        // Plan with trial
        $planWithTrial = SubscriptionPlan::factory()->create([
            'trial_days' => 14,
        ]);
        $this->assertEquals('14 days', $planWithTrial->getTrialPeriodLabel());

        // Plan with 1 day trial
        $planWithOneDay = SubscriptionPlan::factory()->create([
            'trial_days' => 1,
        ]);
        $this->assertEquals('1 day', $planWithOneDay->getTrialPeriodLabel());

        // Plan without trial
        $planWithoutTrial = SubscriptionPlan::factory()->noTrial()->create();
        $this->assertNull($planWithoutTrial->getTrialPeriodLabel());
    }

    /**
     * Test price is casted to decimal.
     */
    public function test_price_is_casted_to_decimal()
    {
        $plan = SubscriptionPlan::factory()->create([
            'price' => '99.9912',
        ]);

        $this->assertEquals('99.9912', $plan->price);
        $this->assertIsString($plan->price);
    }

    /**
     * Test is_active is casted to boolean.
     */
    public function test_is_active_is_casted_to_boolean()
    {
        $plan = SubscriptionPlan::factory()->create(['is_active' => 1]);

        $this->assertIsBool($plan->is_active);
        $this->assertTrue($plan->is_active);
    }

    /**
     * Test features is casted to array.
     */
    public function test_features_is_casted_to_array()
    {
        $plan = SubscriptionPlan::factory()->create([
            'features' => ['leads', 'contacts'],
        ]);

        $this->assertIsArray($plan->features);
        $this->assertEquals(['leads', 'contacts'], $plan->features);
    }

    /**
     * Test max_users is casted to integer.
     */
    public function test_max_users_is_casted_to_integer()
    {
        $plan = SubscriptionPlan::factory()->create([
            'max_users' => '100',
        ]);

        $this->assertIsInt($plan->max_users);
        $this->assertEquals(100, $plan->max_users);
    }

    /**
     * Test unlimited plan (all limits are null).
     */
    public function test_unlimited_plan()
    {
        $plan = SubscriptionPlan::factory()->unlimited()->create();

        $this->assertNull($plan->max_users);
        $this->assertNull($plan->max_contacts);
        $this->assertNull($plan->max_leads);
        $this->assertNull($plan->max_storage_mb);

        $this->assertFalse($plan->hasLimit('users'));
        $this->assertFalse($plan->hasLimit('contacts'));
    }

    /**
     * Test plan with no trial period.
     */
    public function test_plan_with_no_trial()
    {
        $plan = SubscriptionPlan::factory()->noTrial()->create();

        $this->assertNull($plan->trial_days);
        $this->assertNull($plan->getTrialPeriodLabel());
    }

    /**
     * Test unique code constraint.
     */
    public function test_code_must_be_unique()
    {
        SubscriptionPlan::factory()->create(['code' => 'basic']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        SubscriptionPlan::factory()->create(['code' => 'basic']);
    }
}
