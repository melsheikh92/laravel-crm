<?php

namespace Webkul\Tenant\Tests\Unit;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Invoice;
use Webkul\Tenant\Models\PaymentMethod;

class TenantSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a subscription can be created.
     */
    public function test_subscription_can_be_created()
    {
        $tenant = Tenant::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        $subscription = TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('tenant_subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);
    }

    /**
     * Test active scope.
     */
    public function test_active_scope()
    {
        $tenant = Tenant::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        // Active subscription
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'ends_at' => Carbon::now()->addMonth(),
        ]);

        // Cancelled subscription
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'cancelled',
        ]);

        // Expired subscription
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'ends_at' => Carbon::now()->subDay(),
        ]);

        $activeSubscriptions = TenantSubscription::active()->get();

        $this->assertCount(1, $activeSubscriptions);
    }

    /**
     * Test cancelled scope.
     */
    public function test_cancelled_scope()
    {
        $tenant = Tenant::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'cancelled',
        ]);

        $cancelledSubscriptions = TenantSubscription::cancelled()->get();

        $this->assertCount(1, $cancelledSubscriptions);
        $this->assertEquals('cancelled', $cancelledSubscriptions->first()->status);
    }

    /**
     * Test onTrial scope.
     */
    public function test_on_trial_scope()
    {
        $tenant = Tenant::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        // Active trial
        TenantSubscription::factory()->trial()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'trial_ends_at' => Carbon::now()->addDays(14),
        ]);

        // Expired trial
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'trial',
            'trial_ends_at' => Carbon::now()->subDay(),
        ]);

        // Active subscription (not on trial)
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $trialSubscriptions = TenantSubscription::onTrial()->get();

        $this->assertCount(1, $trialSubscriptions);
    }

    /**
     * Test expired scope.
     */
    public function test_expired_scope()
    {
        $tenant = Tenant::factory()->create();
        $plan = SubscriptionPlan::factory()->create();

        // Expired by status
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'expired',
        ]);

        // Expired by end date
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'ends_at' => Carbon::now()->subDay(),
        ]);

        // Active subscription
        TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'ends_at' => Carbon::now()->addMonth(),
        ]);

        $expiredSubscriptions = TenantSubscription::expired()->get();

        $this->assertCount(2, $expiredSubscriptions);
    }

    /**
     * Test isActive method.
     */
    public function test_is_active_method()
    {
        // Active with future end date
        $subscription1 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => Carbon::now()->addMonth(),
        ]);
        $this->assertTrue($subscription1->isActive());

        // Active without end date (auto-renewing)
        $subscription2 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => null,
        ]);
        $this->assertTrue($subscription2->isActive());

        // Cancelled
        $subscription3 = TenantSubscription::factory()->cancelled()->create();
        $this->assertFalse($subscription3->isActive());

        // Expired
        $subscription4 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => Carbon::now()->subDay(),
        ]);
        $this->assertFalse($subscription4->isActive());
    }

    /**
     * Test isCancelled method.
     */
    public function test_is_cancelled_method()
    {
        $cancelledSubscription = TenantSubscription::factory()->cancelled()->create();
        $activeSubscription = TenantSubscription::factory()->create();

        $this->assertTrue($cancelledSubscription->isCancelled());
        $this->assertFalse($activeSubscription->isCancelled());
    }

    /**
     * Test isOnTrial method.
     */
    public function test_is_on_trial_method()
    {
        // Active trial
        $trialSubscription = TenantSubscription::factory()->trial()->create([
            'trial_ends_at' => Carbon::now()->addDays(14),
        ]);
        $this->assertTrue($trialSubscription->isOnTrial());

        // Expired trial
        $expiredTrialSubscription = TenantSubscription::factory()->create([
            'status' => 'trial',
            'trial_ends_at' => Carbon::now()->subDay(),
        ]);
        $this->assertFalse($expiredTrialSubscription->isOnTrial());

        // Active subscription (not on trial)
        $activeSubscription = TenantSubscription::factory()->create();
        $this->assertFalse($activeSubscription->isOnTrial());
    }

    /**
     * Test isExpired method.
     */
    public function test_is_expired_method()
    {
        // Expired by status
        $subscription1 = TenantSubscription::factory()->create([
            'status' => 'expired',
        ]);
        $this->assertTrue($subscription1->isExpired());

        // Expired by end date
        $subscription2 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => Carbon::now()->subDay(),
        ]);
        $this->assertTrue($subscription2->isExpired());

        // Active subscription
        $subscription3 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => Carbon::now()->addMonth(),
        ]);
        $this->assertFalse($subscription3->isExpired());

        // Auto-renewing subscription (no end date)
        $subscription4 = TenantSubscription::factory()->create([
            'status' => 'active',
            'ends_at' => null,
        ]);
        $this->assertFalse($subscription4->isExpired());
    }

    /**
     * Test isInGracePeriod method.
     */
    public function test_is_in_grace_period_method()
    {
        // In grace period
        $subscription1 = TenantSubscription::factory()->pastDue()->create([
            'grace_period_ends_at' => Carbon::now()->addDays(7),
        ]);
        $this->assertTrue($subscription1->isInGracePeriod());

        // Past due but grace period expired
        $subscription2 = TenantSubscription::factory()->pastDue()->create([
            'grace_period_ends_at' => Carbon::now()->subDay(),
        ]);
        $this->assertFalse($subscription2->isInGracePeriod());

        // Active subscription
        $subscription3 = TenantSubscription::factory()->create();
        $this->assertFalse($subscription3->isInGracePeriod());
    }

    /**
     * Test isAutoRenewalDisabled method.
     */
    public function test_is_auto_renewal_disabled_method()
    {
        // Auto-renewal disabled
        $subscription1 = TenantSubscription::factory()->create([
            'gateway_data' => ['cancel_at_period_end' => true],
        ]);
        $this->assertTrue($subscription1->isAutoRenewalDisabled());

        // Auto-renewal enabled
        $subscription2 = TenantSubscription::factory()->create([
            'gateway_data' => ['cancel_at_period_end' => false],
        ]);
        $this->assertFalse($subscription2->isAutoRenewalDisabled());

        // No gateway data
        $subscription3 = TenantSubscription::factory()->create([
            'gateway_data' => [],
        ]);
        $this->assertFalse($subscription3->isAutoRenewalDisabled());
    }

    /**
     * Test cancel method.
     */
    public function test_cancel_method()
    {
        $subscription = TenantSubscription::factory()->create([
            'status' => 'active',
        ]);

        $result = $subscription->cancel();

        $this->assertTrue($result);
        $this->assertEquals('cancelled', $subscription->fresh()->status);
    }

    /**
     * Test markAsExpired method.
     */
    public function test_mark_as_expired_method()
    {
        $subscription = TenantSubscription::factory()->create([
            'status' => 'active',
        ]);

        $result = $subscription->markAsExpired();

        $this->assertTrue($result);
        $this->assertEquals('expired', $subscription->fresh()->status);
    }

    /**
     * Test getRemainingDays method.
     */
    public function test_get_remaining_days_method()
    {
        // With end date
        $subscription1 = TenantSubscription::factory()->create([
            'ends_at' => Carbon::now()->addDays(30),
        ]);
        $this->assertEquals(30, $subscription1->getRemainingDays());

        // Without end date (auto-renewing)
        $subscription2 = TenantSubscription::factory()->create([
            'ends_at' => null,
        ]);
        $this->assertNull($subscription2->getRemainingDays());

        // Already expired
        $subscription3 = TenantSubscription::factory()->create([
            'ends_at' => Carbon::now()->subDays(5),
        ]);
        $this->assertEquals(-5, $subscription3->getRemainingDays());
    }

    /**
     * Test getRemainingTrialDays method.
     */
    public function test_get_remaining_trial_days_method()
    {
        // On trial
        $subscription1 = TenantSubscription::factory()->trial()->create([
            'trial_ends_at' => Carbon::now()->addDays(14),
        ]);
        $this->assertEquals(14, $subscription1->getRemainingTrialDays());

        // No trial
        $subscription2 = TenantSubscription::factory()->create([
            'trial_ends_at' => null,
        ]);
        $this->assertNull($subscription2->getRemainingTrialDays());

        // Trial expired
        $subscription3 = TenantSubscription::factory()->create([
            'trial_ends_at' => Carbon::now()->subDays(3),
        ]);
        $this->assertEquals(-3, $subscription3->getRemainingTrialDays());
    }

    /**
     * Test tenant relationship.
     */
    public function test_tenant_relationship()
    {
        $tenant = Tenant::factory()->create();
        $subscription = TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
        ]);

        $this->assertInstanceOf(Tenant::class, $subscription->tenant);
        $this->assertEquals($tenant->id, $subscription->tenant->id);
    }

    /**
     * Test plan relationship.
     */
    public function test_plan_relationship()
    {
        $plan = SubscriptionPlan::factory()->create();
        $subscription = TenantSubscription::factory()->create([
            'plan_id' => $plan->id,
        ]);

        $this->assertInstanceOf(SubscriptionPlan::class, $subscription->plan);
        $this->assertEquals($plan->id, $subscription->plan->id);
    }

    /**
     * Test invoices relationship.
     */
    public function test_invoices_relationship()
    {
        $subscription = TenantSubscription::factory()->create();

        $invoice1 = Invoice::factory()->create([
            'subscription_id' => $subscription->id,
        ]);
        $invoice2 = Invoice::factory()->create([
            'subscription_id' => $subscription->id,
        ]);

        $invoices = $subscription->invoices;

        $this->assertCount(2, $invoices);
        $this->assertTrue($invoices->contains($invoice1));
        $this->assertTrue($invoices->contains($invoice2));
    }

    /**
     * Test paymentMethod relationship.
     */
    public function test_payment_method_relationship()
    {
        $paymentMethod = PaymentMethod::factory()->create();
        $subscription = TenantSubscription::factory()->create([
            'payment_method_id' => $paymentMethod->id,
        ]);

        $this->assertInstanceOf(PaymentMethod::class, $subscription->paymentMethod);
        $this->assertEquals($paymentMethod->id, $subscription->paymentMethod->id);
    }

    /**
     * Test datetime casts.
     */
    public function test_datetime_casts()
    {
        $subscription = TenantSubscription::factory()->create([
            'starts_at' => '2024-01-01 00:00:00',
            'ends_at' => '2024-02-01 00:00:00',
            'trial_ends_at' => '2024-01-15 00:00:00',
            'grace_period_ends_at' => '2024-02-08 00:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $subscription->starts_at);
        $this->assertInstanceOf(Carbon::class, $subscription->ends_at);
        $this->assertInstanceOf(Carbon::class, $subscription->trial_ends_at);
        $this->assertInstanceOf(Carbon::class, $subscription->grace_period_ends_at);
    }

    /**
     * Test gateway_data is casted to array.
     */
    public function test_gateway_data_is_casted_to_array()
    {
        $gatewayData = [
            'customer_id' => 'cus_123',
            'subscription_id' => 'sub_456',
        ];

        $subscription = TenantSubscription::factory()->create([
            'gateway_data' => $gatewayData,
        ]);

        $this->assertIsArray($subscription->gateway_data);
        $this->assertEquals($gatewayData, $subscription->gateway_data);
    }
}
