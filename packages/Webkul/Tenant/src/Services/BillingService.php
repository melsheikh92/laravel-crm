<?php

namespace Webkul\Tenant\Services;

/**
 * Billing Service
 *
 * Core service for managing billing operations including subscriptions,
 * invoices, and payment processing. Will be fully implemented in subtask 7.3.
 */
class BillingService
{
    /**
     * Create a new subscription for a tenant.
     *
     * @param  int  $tenantId
     * @param  string  $planId
     * @param  array  $paymentMethod
     * @return mixed
     */
    public function createSubscription(int $tenantId, string $planId, array $paymentMethod)
    {
        // Implementation in subtask 7.3
    }

    /**
     * Update tenant subscription.
     *
     * @param  int  $tenantId
     * @param  string  $newPlanId
     * @return mixed
     */
    public function updateSubscription(int $tenantId, string $newPlanId)
    {
        // Implementation in subtask 7.3
    }

    /**
     * Cancel tenant subscription.
     *
     * @param  int  $tenantId
     * @return mixed
     */
    public function cancelSubscription(int $tenantId)
    {
        // Implementation in subtask 7.3
    }

    /**
     * Resume cancelled subscription.
     *
     * @param  int  $tenantId
     * @return mixed
     */
    public function resumeSubscription(int $tenantId)
    {
        // Implementation in subtask 7.3
    }
}
