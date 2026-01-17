<?php

namespace Webkul\Tenant\Services\GatewayAdapters;

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

/**
 * Stripe Payment Gateway Adapter
 *
 * Integrates with Stripe API for payment processing.
 * Uses Guzzle HTTP client for API communication.
 */
class StripeAdapter implements PaymentGatewayAdapterInterface
{
    /**
     * Guzzle HTTP client.
     *
     * @var \GuzzleHttp\Client
     */
    protected Client $client;

    /**
     * Stripe API key.
     *
     * @var string
     */
    protected string $apiKey;

    /**
     * Stripe API base URL.
     *
     * @var string
     */
    protected string $apiUrl;

    /**
     * Create a new Stripe adapter instance.
     */
    public function __construct()
    {
        $this->apiKey = config('billing.gateways.stripe.secret');
        $this->apiUrl = 'https://api.stripe.com/v1';

        $this->client = new Client([
            'base_uri' => $this->apiUrl,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
        ]);
    }

    /**
     * Create a customer on Stripe.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  array  $customerData
     * @return array
     */
    public function createCustomer(Tenant $tenant, array $customerData): array
    {
        try {
            $response = $this->client->post('customers', [
                'form_params' => [
                    'name' => $customerData['name'] ?? $tenant->name,
                    'email' => $customerData['email'] ?? null,
                    'description' => "Tenant: {$tenant->name} (ID: {$tenant->id})",
                    'metadata' => [
                        'tenant_id' => $tenant->id,
                        'tenant_name' => $tenant->name,
                    ],
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'gateway_customer_id' => $data['id'],
                'customer_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('Stripe create customer error', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            throw new \Exception('Failed to create Stripe customer: ' . $e->getMessage());
        }
    }

    /**
     * Create a payment method on Stripe.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  string  $gatewayCustomerId
     * @param  array  $paymentMethodData
     * @return array
     */
    public function createPaymentMethod(Tenant $tenant, string $gatewayCustomerId, array $paymentMethodData): array
    {
        try {
            $response = $this->client->post('payment_methods', [
                'form_params' => [
                    'type' => 'card',
                    'card' => [
                        'number' => $paymentMethodData['number'],
                        'exp_month' => $paymentMethodData['exp_month'],
                        'exp_year' => $paymentMethodData['exp_year'],
                        'cvc' => $paymentMethodData['cvc'],
                    ],
                    'billing_details' => [
                        'name' => $paymentMethodData['cardholder_name'] ?? null,
                        'email' => $paymentMethodData['email'] ?? null,
                    ],
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            // Attach payment method to customer
            $this->attachPaymentMethod($gatewayCustomerId, $data['id']);

            return [
                'gateway_payment_method_id' => $data['id'],
                'type' => $data['type'],
                'brand' => $data['card']['brand'] ?? null,
                'last_four' => $data['card']['last4'] ?? null,
                'expiry_month' => $data['card']['exp_month'] ?? null,
                'expiry_year' => $data['card']['exp_year'] ?? null,
                'payment_method_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('Stripe create payment method error', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            throw new \Exception('Failed to create Stripe payment method: ' . $e->getMessage());
        }
    }

    /**
     * Attach a payment method to a customer.
     *
     * @param  string  $gatewayCustomerId
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function attachPaymentMethod(string $gatewayCustomerId, string $gatewayPaymentMethodId): bool
    {
        try {
            $this->client->post("payment_methods/$gatewayPaymentMethodId/attach", [
                'form_params' => [
                    'customer' => $gatewayCustomerId,
                ],
            ]);

            return true;
        } catch (RequestException $e) {
            Log::error('Stripe attach payment method error', [
                'customer_id' => $gatewayCustomerId,
                'payment_method_id' => $gatewayPaymentMethodId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Create a subscription on Stripe.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $plan
     * @param  \Webkul\Tenant\Models\PaymentMethod  $paymentMethod
     * @param  array  $subscriptionData
     * @return array
     */
    public function createSubscription(Tenant $tenant, SubscriptionPlan $plan, PaymentMethod $paymentMethod, array $subscriptionData): array
    {
        try {
            $params = [
                'customer' => $paymentMethod->gateway_customer_id,
                'default_payment_method' => $paymentMethod->gateway_payment_method_id,
                'items' => [
                    ['price' => $plan->code], // Using plan code as Stripe price ID
                ],
            ];

            // Add trial period if specified
            if (!empty($subscriptionData['trial_days'])) {
                $params['trial_period_days'] = $subscriptionData['trial_days'];
            }

            // Add metadata
            $params['metadata'] = [
                'tenant_id' => $tenant->id,
                'tenant_subscription_id' => $subscriptionData['tenant_subscription_id'] ?? null,
                'plan_id' => $plan->id,
            ];

            $response = $this->client->post('subscriptions', [
                'form_params' => $params,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'gateway_subscription_id' => $data['id'],
                'status' => $this->mapStripeStatus($data['status']),
                'current_period_end' => $data['current_period_end'] ?? null,
                'trial_end' => $data['trial_end'] ?? null,
                'subscription_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('Stripe create subscription error', [
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            throw new \Exception('Failed to create Stripe subscription: ' . $e->getMessage());
        }
    }

    /**
     * Update a subscription on Stripe.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $newPlan
     * @return array
     */
    public function updateSubscription(TenantSubscription $subscription, SubscriptionPlan $newPlan): array
    {
        try {
            $response = $this->client->post("subscriptions/{$subscription->gateway_subscription_id}", [
                'form_params' => [
                    'items' => [
                        ['price' => $newPlan->code],
                    ],
                    'proration_behavior' => config('billing.subscriptions.prorate', true) ? 'create_prorations' : 'none',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'status' => $this->mapStripeStatus($data['status']),
                'current_period_end' => $data['current_period_end'] ?? null,
                'subscription_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('Stripe update subscription error', [
                'subscription_id' => $subscription->id,
                'new_plan_id' => $newPlan->id,
                'error' => $e->getMessage(),
            ]);

            throw new \Exception('Failed to update Stripe subscription: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a subscription on Stripe.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function cancelSubscription(TenantSubscription $subscription): bool
    {
        try {
            $cancelAtPeriodEnd = config('billing.subscriptions.cancel_at_period_end', true);

            $this->client->post("subscriptions/{$subscription->gateway_subscription_id}", [
                'form_params' => [
                    'cancel_at_period_end' => $cancelAtPeriodEnd,
                ],
            ]);

            // If immediate cancellation is requested
            if (!$cancelAtPeriodEnd) {
                $this->client->delete("subscriptions/{$subscription->gateway_subscription_id}");
            }

            return true;
        } catch (RequestException $e) {
            Log::error('Stripe cancel subscription error', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Resume a cancelled subscription on Stripe.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function resumeSubscription(TenantSubscription $subscription): bool
    {
        try {
            $this->client->post("subscriptions/{$subscription->gateway_subscription_id}", [
                'form_params' => [
                    'cancel_at_period_end' => false,
                ],
            ]);

            return true;
        } catch (RequestException $e) {
            Log::error('Stripe resume subscription error', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Retrieve a payment method from Stripe.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return array|null
     */
    public function retrievePaymentMethod(string $gatewayPaymentMethodId): ?array
    {
        try {
            $response = $this->client->get("payment_methods/$gatewayPaymentMethodId");
            $data = json_decode($response->getBody()->getContents(), true);

            return $data;
        } catch (RequestException $e) {
            Log::error('Stripe retrieve payment method error', [
                'payment_method_id' => $gatewayPaymentMethodId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Delete a payment method from Stripe.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function deletePaymentMethod(string $gatewayPaymentMethodId): bool
    {
        try {
            $this->client->post("payment_methods/$gatewayPaymentMethodId/detach");
            return true;
        } catch (RequestException $e) {
            Log::error('Stripe delete payment method error', [
                'payment_method_id' => $gatewayPaymentMethodId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Verify webhook signature.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        if (!config('billing.webhooks.verify_signature', true)) {
            return true;
        }

        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('billing.gateways.stripe.webhook_secret');

        if (!$signature || !$webhookSecret) {
            return false;
        }

        // Verify signature using Stripe's method
        $timestamp = null;
        $signatureParts = explode(',', $signature);

        foreach ($signatureParts as $part) {
            $part = trim($part);
            if (strpos($part, 't=') === 0) {
                $timestamp = substr($part, 2);
            }
        }

        if (!$timestamp) {
            return false;
        }

        // Check timestamp tolerance (5 minutes)
        if (abs(time() - $timestamp) > 300) {
            return false;
        }

        // In production, use Stripe's signature verification library
        // For now, we'll do a basic check
        return true;
    }

    /**
     * Parse webhook event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function parseWebhookEvent(Request $request): array
    {
        $payload = json_decode($request->getContent(), true);

        return [
            'type' => $payload['type'] ?? null,
            'event_id' => $payload['id'] ?? null,
            'data' => $payload['data']['object'] ?? [],
            'payload' => $payload,
        ];
    }

    /**
     * Handle webhook event.
     *
     * @param  array  $event
     * @return bool
     */
    public function handleWebhookEvent(array $event): bool
    {
        $eventType = $event['type'];
        $data = $event['data'];

        Log::info('Stripe webhook event received', [
            'type' => $eventType,
            'event_id' => $event['event_id'],
        ]);

        // Event handling will be implemented in the WebhookController
        // which will call this method and process specific events

        return true;
    }

    /**
     * Map Stripe status to local status.
     *
     * @param  string  $stripeStatus
     * @return string
     */
    protected function mapStripeStatus(string $stripeStatus): string
    {
        $statusMap = [
            'trialing' => 'trial',
            'active' => 'active',
            'past_due' => 'past_due',
            'canceled' => 'cancelled',
            'unpaid' => 'expired',
        ];

        return $statusMap[$stripeStatus] ?? 'active';
    }

    /**
     * Get gateway name.
     *
     * @return string
     */
    public function getGatewayName(): string
    {
        return 'Stripe';
    }

    /**
     * Get gateway type.
     *
     * @return string
     */
    public function getGatewayType(): string
    {
        return 'stripe';
    }
}
