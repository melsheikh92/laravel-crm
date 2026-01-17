<?php

namespace Webkul\Tenant\Services\GatewayAdapters;

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\PaymentMethod;
use Illuminate\Http\Request;

/**
 * Payment Gateway Adapter Interface
 *
 * All payment gateway adapters must implement this interface.
 * Provides a unified API for different payment gateways (Stripe, PayPal, etc.)
 */
interface PaymentGatewayAdapterInterface
{
    /**
     * Create a customer on the payment gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  array  $customerData
     * @return array Customer data with gateway_customer_id
     */
    public function createCustomer(Tenant $tenant, array $customerData): array;

    /**
     * Create a payment method on the gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  string  $gatewayCustomerId
     * @param  array  $paymentMethodData
     * @return array Payment method data with gateway_payment_method_id
     */
    public function createPaymentMethod(Tenant $tenant, string $gatewayCustomerId, array $paymentMethodData): array;

    /**
     * Attach a payment method to a customer.
     *
     * @param  string  $gatewayCustomerId
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function attachPaymentMethod(string $gatewayCustomerId, string $gatewayPaymentMethodId): bool;

    /**
     * Create a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $plan
     * @param  \Webkul\Tenant\Models\PaymentMethod  $paymentMethod
     * @param  array  $subscriptionData
     * @return array Subscription data with gateway_subscription_id
     */
    public function createSubscription(Tenant $tenant, SubscriptionPlan $plan, PaymentMethod $paymentMethod, array $subscriptionData): array;

    /**
     * Update a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $newPlan
     * @return array Updated subscription data
     */
    public function updateSubscription(TenantSubscription $subscription, SubscriptionPlan $newPlan): array;

    /**
     * Cancel a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function cancelSubscription(TenantSubscription $subscription): bool;

    /**
     * Resume a cancelled subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function resumeSubscription(TenantSubscription $subscription): bool;

    /**
     * Retrieve a payment method from the gateway.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return array|null Payment method data or null if not found
     */
    public function retrievePaymentMethod(string $gatewayPaymentMethodId): ?array;

    /**
     * Delete a payment method from the gateway.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function deletePaymentMethod(string $gatewayPaymentMethodId): bool;

    /**
     * Verify webhook signature.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    public function verifyWebhookSignature(Request $request): bool;

    /**
     * Parse webhook event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array Parsed event data with type, payload, etc.
     */
    public function parseWebhookEvent(Request $request): array;

    /**
     * Handle webhook event.
     *
     * @param  array  $event Parsed event data
     * @return bool
     */
    public function handleWebhookEvent(array $event): bool;

    /**
     * Get gateway name.
     *
     * @return string
     */
    public function getGatewayName(): string;

    /**
     * Get gateway type.
     *
     * @return string
     */
    public function getGatewayType(): string;
}
