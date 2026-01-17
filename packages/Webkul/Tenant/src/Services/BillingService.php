<?php

namespace Webkul\Tenant\Services;

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\PaymentMethod;
use Webkul\Tenant\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Billing Service
 *
 * Core service for managing billing operations including subscriptions,
 * invoices, and payment processing.
 */
class BillingService
{
    /**
     * Payment gateway manager instance.
     *
     * @var \Webkul\Tenant\Services\PaymentGatewayManager
     */
    protected PaymentGatewayManager $gatewayManager;

    /**
     * Invoice service instance.
     *
     * @var \Webkul\Tenant\Services\InvoiceService
     */
    protected InvoiceService $invoiceService;

    /**
     * Create a new BillingService instance.
     */
    public function __construct(PaymentGatewayManager $gatewayManager, InvoiceService $invoiceService)
    {
        $this->gatewayManager = $gatewayManager;
        $this->invoiceService = $invoiceService;
    }

    /**
     * Create a new subscription for a tenant.
     *
     * @param  int  $tenantId
     * @param  int  $planId
     * @param  int  $paymentMethodId
     * @param  array  $subscriptionData
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function createSubscription(int $tenantId, int $planId, int $paymentMethodId, array $subscriptionData = []): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $tenant = Tenant::find($tenantId);
            $plan = SubscriptionPlan::find($planId);
            $paymentMethod = PaymentMethod::find($paymentMethodId);

            if (!$tenant || !$plan || !$paymentMethod) {
                throw new Exception('Tenant, plan, or payment method not found');
            }

            // Check if payment method belongs to tenant
            if ($paymentMethod->tenant_id !== $tenant->id) {
                throw new Exception('Payment method does not belong to this tenant');
            }

            // Prepare subscription data for gateway
            $gatewaySubscriptionData = array_merge($subscriptionData, [
                'tenant_subscription_id' => null, // Will be set after creation
            ]);

            // Create subscription on payment gateway
            $gatewayResult = $this->gatewayManager->createSubscription(
                $tenant,
                $plan,
                $paymentMethod,
                $gatewaySubscriptionData,
                $paymentMethod->gateway_type
            );

            // Create local subscription record
            $subscription = TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'payment_method_id' => $paymentMethod->id,
                'gateway_type' => $paymentMethod->gateway_type,
                'gateway_subscription_id' => $gatewayResult['gateway_subscription_id'],
                'status' => $gatewayResult['status'],
                'starts_at' => isset($subscriptionData['trial_days']) && $subscriptionData['trial_days'] > 0
                    ? Carbon::now()
                    : Carbon::now(),
                'trial_ends_at' => isset($subscriptionData['trial_days']) && $subscriptionData['trial_days'] > 0
                    ? Carbon::now()->addDays($subscriptionData['trial_days'])
                    : null,
                'ends_at' => $this->calculateSubscriptionEndDate($plan),
                'gateway_data' => $gatewayResult['subscription_data'] ?? [],
            ]);

            // Generate initial invoice if not on trial
            if (!($subscription->isOnTrial())) {
                $this->invoiceService->generateInvoice($subscription->id);
            }

            DB::commit();

            Log::info('Subscription created successfully', [
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to create subscription', [
                'tenant_id' => $tenantId,
                'plan_id' => $planId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Update tenant subscription.
     *
     * @param  int  $tenantId
     * @param  int  $newPlanId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function updateSubscription(int $tenantId, int $newPlanId): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::where('tenant_id', $tenantId)
                ->active()
                ->first();

            if (!$subscription) {
                throw new Exception('No active subscription found for tenant');
            }

            $newPlan = SubscriptionPlan::find($newPlanId);
            if (!$newPlan) {
                throw new Exception('New plan not found');
            }

            // Update subscription on payment gateway
            $gatewayResult = $this->gatewayManager->updateSubscription(
                $subscription,
                $newPlan
            );

            // Update local subscription record
            $subscription->update([
                'plan_id' => $newPlan->id,
                'status' => $gatewayResult['status'],
                'ends_at' => $this->calculateSubscriptionEndDate($newPlan),
                'gateway_data' => $gatewayResult['subscription_data'] ?? [],
            ]);

            // Generate prorated invoice if configured
            if (config('billing.subscriptions.prorate', true)) {
                $this->invoiceService->generateInvoice($subscription->id, true);
            }

            DB::commit();

            Log::info('Subscription updated successfully', [
                'tenant_id' => $tenantId,
                'subscription_id' => $subscription->id,
                'new_plan_id' => $newPlanId,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to update subscription', [
                'tenant_id' => $tenantId,
                'new_plan_id' => $newPlanId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Cancel tenant subscription.
     *
     * @param  int  $tenantId
     * @param  bool  $atPeriodEnd
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function cancelSubscription(int $tenantId, bool $atPeriodEnd = true): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::where('tenant_id', $tenantId)
                ->active()
                ->first();

            if (!$subscription) {
                throw new Exception('No active subscription found for tenant');
            }

            // Cancel on payment gateway
            $this->gatewayManager->cancelSubscription($subscription);

            // Update local subscription record
            if ($atPeriodEnd) {
                $subscription->update([
                    'status' => 'active', // Still active until period ends
                    'gateway_data' => array_merge($subscription->gateway_data ?? [], [
                        'cancel_at_period_end' => true,
                    ]),
                ]);
            } else {
                $subscription->cancel();
            }

            DB::commit();

            Log::info('Subscription cancelled successfully', [
                'tenant_id' => $tenantId,
                'subscription_id' => $subscription->id,
                'at_period_end' => $atPeriodEnd,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to cancel subscription', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Resume cancelled subscription.
     *
     * @param  int  $tenantId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function resumeSubscription(int $tenantId): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::where('tenant_id', $tenantId)
                ->cancelled()
                ->first();

            if (!$subscription) {
                throw new Exception('No cancelled subscription found for tenant');
            }

            // Resume on payment gateway
            $this->gatewayManager->resumeSubscription($subscription);

            // Update local subscription record
            $subscription->update([
                'status' => 'active',
                'gateway_data' => array_merge($subscription->gateway_data ?? [], [
                    'cancel_at_period_end' => false,
                ]),
            ]);

            DB::commit();

            Log::info('Subscription resumed successfully', [
                'tenant_id' => $tenantId,
                'subscription_id' => $subscription->id,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to resume subscription', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Calculate subscription end date based on plan billing interval.
     *
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $plan
     * @return \Carbon\Carbon
     */
    protected function calculateSubscriptionEndDate(SubscriptionPlan $plan): Carbon
    {
        $now = Carbon::now();

        return match ($plan->billing_interval) {
            'monthly' => $now->addMonth(),
            'quarterly' => $now->addMonths(3),
            'yearly' => $now->addYear(),
            default => $now->addMonth(),
        };
    }

    /**
     * Sync subscription status from payment gateway.
     *
     * @param  int  $subscriptionId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function syncSubscriptionStatus(int $subscriptionId): TenantSubscription
    {
        $subscription = TenantSubscription::find($subscriptionId);

        if (!$subscription) {
            throw new Exception('Subscription not found');
        }

        // Retrieve subscription status from gateway
        $gatewayData = $this->gatewayManager->getGateway($subscription->gateway_type)
            ->retrievePaymentMethod($subscription->gateway_subscription_id);

        // Update local subscription if status changed
        if (isset($gatewayData['status'])) {
            $subscription->update([
                'status' => $gatewayData['status'],
                'gateway_data' => $gatewayData,
            ]);
        }

        return $subscription;
    }
}
