<?php

namespace Webkul\Tenant\Services;

/**
 * Payment Gateway Manager
 *
 * Manages payment gateway integrations (Stripe, PayPal, etc.).
 * Will be fully implemented in subtask 7.3.
 */
class PaymentGatewayManager
{
    /**
     * Get the default payment gateway instance.
     *
     * @return mixed
     */
    public function getDefaultGateway()
    {
        $gateway = config('billing.default_gateway', 'stripe');

        return $this->getGateway($gateway);
    }

    /**
     * Get a specific payment gateway instance.
     *
     * @param  string  $gateway
     * @return mixed
     */
    public function getGateway(string $gateway)
    {
        // Implementation in subtask 7.3
        // Will return gateway-specific adapter (Stripe, PayPal, etc.)
    }

    /**
     * Create a customer on the payment gateway.
     *
     * @param  array  $customerData
     * @param  string|null  $gateway
     * @return mixed
     */
    public function createCustomer(array $customerData, ?string $gateway = null)
    {
        // Implementation in subtask 7.3
    }

    /**
     * Create payment method on the gateway.
     *
     * @param  mixed  $customer
     * @param  array  $paymentMethod
     * @param  string|null  $gateway
     * @return mixed
     */
    public function createPaymentMethod($customer, array $paymentMethod, ?string $gateway = null)
    {
        // Implementation in subtask 7.3
    }
}
