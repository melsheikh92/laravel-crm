<?php

namespace Webkul\Tenant\Services;

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\PaymentMethod;
use Webkul\Tenant\Services\GatewayAdapters\PaymentGatewayAdapterInterface;
use Webkul\Tenant\Services\GatewayAdapters\StripeAdapter;
use Webkul\Tenant\Services\GatewayAdapters\PayPalAdapter;
use Illuminate\Support\Facades\Log;

/**
 * Payment Gateway Manager
 *
 * Manages payment gateway integrations (Stripe, PayPal, etc.).
 * Provides a unified interface for working with different payment gateways.
 */
class PaymentGatewayManager
{
    /**
     * Gateway adapter instances cache.
     *
     * @var array
     */
    protected array $adapters = [];

    /**
     * Get the default payment gateway instance.
     *
     * @return \Webkul\Tenant\Services\GatewayAdapters\PaymentGatewayAdapterInterface
     */
    public function getDefaultGateway(): PaymentGatewayAdapterInterface
    {
        $gateway = config('billing.default_gateway', 'stripe');

        return $this->getGateway($gateway);
    }

    /**
     * Get a specific payment gateway instance.
     *
     * @param  string  $gateway
     * @return \Webkul\Tenant\Services\GatewayAdapters\PaymentGatewayAdapterInterface
     */
    public function getGateway(string $gateway): PaymentGatewayAdapterInterface
    {
        // Return cached instance if available
        if (isset($this->adapters[$gateway])) {
            return $this->adapters[$gateway];
        }

        // Create new adapter instance based on gateway type
        $adapter = $this->createAdapter($gateway);

        $this->adapters[$gateway] = $adapter;

        return $adapter;
    }

    /**
     * Create a gateway adapter instance.
     *
     * @param  string  $gateway
     * @return \Webkul\Tenant\Services\GatewayAdapters\PaymentGatewayAdapterInterface
     */
    protected function createAdapter(string $gateway): PaymentGatewayAdapterInterface
    {
        return match ($gateway) {
            'stripe' => new StripeAdapter(),
            'paypal' => new PayPalAdapter(),
            'local' => throw new \Exception('Local billing does not support payment gateway operations'),
            default => throw new \Exception("Unsupported payment gateway: {$gateway}"),
        };
    }

    /**
     * Create a customer on the payment gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  array  $customerData
     * @param  string|null  $gateway
     * @return array
     */
    public function createCustomer(Tenant $tenant, array $customerData, ?string $gateway = null): array
    {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getDefaultGateway();

        return $adapter->createCustomer($tenant, $customerData);
    }

    /**
     * Create payment method on the gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  string  $gatewayCustomerId
     * @param  array  $paymentMethodData
     * @param  string|null  $gateway
     * @return array
     */
    public function createPaymentMethod(Tenant $tenant, string $gatewayCustomerId, array $paymentMethodData, ?string $gateway = null): array
    {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getDefaultGateway();

        return $adapter->createPaymentMethod($tenant, $gatewayCustomerId, $paymentMethodData);
    }

    /**
     * Attach a payment method to a customer on the gateway.
     *
     * @param  string  $gateway
     * @param  string  $gatewayCustomerId
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function attachPaymentMethod(string $gateway, string $gatewayCustomerId, string $gatewayPaymentMethodId): bool
    {
        $adapter = $this->getGateway($gateway);

        return $adapter->attachPaymentMethod($gatewayCustomerId, $gatewayPaymentMethodId);
    }

    /**
     * Create a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $plan
     * @param  \Webkul\Tenant\Models\PaymentMethod  $paymentMethod
     * @param  array  $subscriptionData
     * @param  string|null  $gateway
     * @return array
     */
    public function createSubscription(
        Tenant $tenant,
        $plan,
        PaymentMethod $paymentMethod,
        array $subscriptionData,
        ?string $gateway = null
    ): array {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getGateway($paymentMethod->gateway_type);

        return $adapter->createSubscription($tenant, $plan, $paymentMethod, $subscriptionData);
    }

    /**
     * Update a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $newPlan
     * @param  string|null  $gateway
     * @return array
     */
    public function updateSubscription($subscription, $newPlan, ?string $gateway = null): array
    {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getGateway($subscription->gateway_type);

        return $adapter->updateSubscription($subscription, $newPlan);
    }

    /**
     * Cancel a subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  string|null  $gateway
     * @return bool
     */
    public function cancelSubscription($subscription, ?string $gateway = null): bool
    {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getGateway($subscription->gateway_type);

        return $adapter->cancelSubscription($subscription);
    }

    /**
     * Resume a cancelled subscription on the gateway.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  string|null  $gateway
     * @return bool
     */
    public function resumeSubscription($subscription, ?string $gateway = null): bool
    {
        $adapter = $gateway
            ? $this->getGateway($gateway)
            : $this->getGateway($subscription->gateway_type);

        return $adapter->resumeSubscription($subscription);
    }

    /**
     * Retrieve a payment method from the gateway.
     *
     * @param  string  $gatewayType
     * @param  string  $gatewayPaymentMethodId
     * @return array|null
     */
    public function retrievePaymentMethod(string $gatewayType, string $gatewayPaymentMethodId): ?array
    {
        $adapter = $this->getGateway($gatewayType);

        return $adapter->retrievePaymentMethod($gatewayPaymentMethodId);
    }

    /**
     * Delete a payment method from the gateway.
     *
     * @param  \Webkul\Tenant\Models\PaymentMethod  $paymentMethod
     * @return bool
     */
    public function deletePaymentMethod(PaymentMethod $paymentMethod): bool
    {
        $adapter = $this->getGateway($paymentMethod->gateway_type);

        return $adapter->deletePaymentMethod($paymentMethod->gateway_payment_method_id);
    }

    /**
     * Get supported gateway types.
     *
     * @return array
     */
    public function getSupportedGateways(): array
    {
        return ['stripe', 'paypal', 'local'];
    }

    /**
     * Check if a gateway is supported.
     *
     * @param  string  $gateway
     * @return bool
     */
    public function isGatewaySupported(string $gateway): bool
    {
        return in_array($gateway, $this->getSupportedGateways());
    }
}
