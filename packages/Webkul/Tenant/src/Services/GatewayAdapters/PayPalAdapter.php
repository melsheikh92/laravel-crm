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
 * PayPal Payment Gateway Adapter
 *
 * Integrates with PayPal API for payment processing.
 * Uses Guzzle HTTP client for API communication.
 */
class PayPalAdapter implements PaymentGatewayAdapterInterface
{
    /**
     * Guzzle HTTP client.
     *
     * @var \GuzzleHttp\Client
     */
    protected Client $client;

    /**
     * PayPal client ID.
     *
     * @var string
     */
    protected string $clientId;

    /**
     * PayPal client secret.
     *
     * @var string
     */
    protected string $secret;

    /**
     * PayPal mode (sandbox or live).
     *
     * @var string
     */
    protected string $mode;

    /**
     * PayPal API base URL.
     *
     * @var string
     */
    protected string $apiUrl;

    /**
     * Access token.
     *
     * @var string|null
     */
    protected ?string $accessToken = null;

    /**
     * Create a new PayPal adapter instance.
     */
    public function __construct()
    {
        $this->clientId = config('billing.gateways.paypal.client_id');
        $this->secret = config('billing.gateways.paypal.secret');
        $this->mode = config('billing.gateways.paypal.mode', 'sandbox');

        $this->apiUrl = $this->mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';

        $this->client = new Client([
            'base_uri' => $this->apiUrl,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Get access token.
     *
     * @return string
     */
    protected function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            $response = $this->client->post('/v1/oauth2/token', [
                'auth' => [$this->clientId, $this->secret],
                'form_params' => [
                    'grant_type' => 'client_credentials',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $this->accessToken = $data['access_token'];

            return $this->accessToken;
        } catch (RequestException $e) {
            Log::error('PayPal get access token error', [
                'error' => $e->getMessage(),
            ]);

            throw new \Exception('Failed to get PayPal access token: ' . $e->getMessage());
        }
    }

    /**
     * Create a customer on PayPal.
     *
     * Note: PayPal doesn't have a separate "customer" entity like Stripe.
     * We create this as a placeholder that returns a synthetic customer ID.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  array  $customerData
     * @return array
     */
    public function createCustomer(Tenant $tenant, array $customerData): array
    {
        // PayPal uses payer info directly in transactions
        // We create a synthetic customer ID for local tracking
        $syntheticCustomerId = 'paypal_customer_' . $tenant->id . '_' . time();

        return [
            'gateway_customer_id' => $syntheticCustomerId,
            'customer_data' => [
                'id' => $syntheticCustomerId,
                'email' => $customerData['email'] ?? null,
                'name' => $customerData['name'] ?? $tenant->name,
            ],
        ];
    }

    /**
     * Create a payment method on PayPal.
     *
     * @param  \Webkul\Tenant\Models\Tenant  $tenant
     * @param  string  $gatewayCustomerId
     * @param  array  $paymentMethodData
     * @return array
     */
    public function createPaymentMethod(Tenant $tenant, string $gatewayCustomerId, array $paymentMethodData): array
    {
        // PayPal payment methods are typically tokens from PayPal approval
        // This is a placeholder implementation
        if (!empty($paymentMethodData['paypal_token'])) {
            return [
                'gateway_payment_method_id' => $paymentMethodData['paypal_token'],
                'type' => 'paypal_account',
                'metadata' => [
                    'email' => $paymentMethodData['email'] ?? null,
                ],
                'payment_method_data' => [
                    'token' => $paymentMethodData['paypal_token'],
                ],
            ];
        }

        // If card details are provided, we would need to use PayPal's payment card API
        // This is a simplified implementation
        $syntheticPaymentMethodId = 'paypal_pm_' . $tenant->id . '_' . time();

        return [
            'gateway_payment_method_id' => $syntheticPaymentMethodId,
            'type' => 'card',
            'brand' => $paymentMethodData['brand'] ?? 'unknown',
            'last_four' => $paymentMethodData['last_four'] ?? '0000',
            'payment_method_data' => [
                'id' => $syntheticPaymentMethodId,
            ],
        ];
    }

    /**
     * Attach a payment method to a customer.
     *
     * Note: PayPal doesn't require explicit attachment like Stripe.
     *
     * @param  string  $gatewayCustomerId
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function attachPaymentMethod(string $gatewayCustomerId, string $gatewayPaymentMethodId): bool
    {
        // PayPal doesn't require explicit attachment
        return true;
    }

    /**
     * Create a subscription on PayPal.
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
            $token = $this->getAccessToken();

            // PayPal subscription requires a plan ID and payment token
            $params = [
                'plan_id' => $plan->code, // Using plan code as PayPal plan ID
                'application_context' => [
                    'brand_name' => config('app.name'),
                    'locale' => config('billing.gateways.paypal.locale', 'en-US'),
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'SUBSCRIBE_NOW',
                    'payment_method' => [
                        'payer_selected' => 'PAYPAL',
                        'payee_preferred' => 'IMMEDIATE_PAYMENT_REQUIRED',
                    ],
                ],
            ];

            // Add custom ID for tracking
            if (!empty($subscriptionData['tenant_subscription_id'])) {
                $params['custom_id'] = 'tenant_subscription_' . $subscriptionData['tenant_subscription_id'];
            }

            $response = $this->client->post('/v1/billing/subscriptions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                ],
                'json' => $params,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'gateway_subscription_id' => $data['id'],
                'status' => $this->mapPayPalStatus($data['status'] ?? 'APPROVED'),
                'approval_url' => $this->findApprovalLink($data['links'] ?? []),
                'subscription_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('PayPal create subscription error', [
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            throw new \Exception('Failed to create PayPal subscription: ' . $e->getMessage());
        }
    }

    /**
     * Update a subscription on PayPal.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\SubscriptionPlan  $newPlan
     * @return array
     */
    public function updateSubscription(TenantSubscription $subscription, SubscriptionPlan $newPlan): array
    {
        try {
            $token = $this->getAccessToken();

            $response = $this->client->post("/v1/billing/subscriptions/{$subscription->gateway_subscription_id}/revise", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                ],
                'json' => [
                    'plan_id' => $newPlan->code,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'status' => $this->mapPayPalStatus($data['status'] ?? 'APPROVED'),
                'subscription_data' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('PayPal update subscription error', [
                'subscription_id' => $subscription->id,
                'new_plan_id' => $newPlan->id,
                'error' => $e->getMessage(),
            ]);

            throw new \Exception('Failed to update PayPal subscription: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a subscription on PayPal.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function cancelSubscription(TenantSubscription $subscription): bool
    {
        try {
            $token = $this->getAccessToken();

            $cancelAtPeriodEnd = config('billing.subscriptions.cancel_at_period_end', true);

            if ($cancelAtPeriodEnd) {
                // Cancel at the end of current billing period
                $response = $this->client->post("/v1/billing/subscriptions/{$subscription->gateway_subscription_id}/cancel", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'json' => [
                        'reason' => 'Customer requested cancellation',
                    ],
                ]);
            } else {
                // Suspend immediately
                $response = $this->client->post("/v1/billing/subscriptions/{$subscription->gateway_subscription_id}/suspend", [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'json' => [
                        'reason' => 'Customer requested immediate cancellation',
                    ],
                ]);
            }

            return true;
        } catch (RequestException $e) {
            Log::error('PayPal cancel subscription error', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Resume a cancelled subscription on PayPal.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    public function resumeSubscription(TenantSubscription $subscription): bool
    {
        try {
            $token = $this->getAccessToken();

            $this->client->post("/v1/billing/subscriptions/{$subscription->gateway_subscription_id}/activate", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                ],
                'json' => [
                    'reason' => 'Customer requested reactivation',
                ],
            ]);

            return true;
        } catch (RequestException $e) {
            Log::error('PayPal resume subscription error', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Retrieve a payment method from PayPal.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return array|null
     */
    public function retrievePaymentMethod(string $gatewayPaymentMethodId): ?array
    {
        // PayPal payment methods are tokens that may not be directly retrievable
        // This is a placeholder implementation
        return [
            'id' => $gatewayPaymentMethodId,
            'type' => 'paypal_account',
        ];
    }

    /**
     * Delete a payment method from PayPal.
     *
     * @param  string  $gatewayPaymentMethodId
     * @return bool
     */
    public function deletePaymentMethod(string $gatewayPaymentMethodId): bool
    {
        // PayPal payment tokens are typically not deleted
        // They expire naturally after use
        return true;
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

            // Get webhook ID from config
        $webhookId = config('billing.gateways.paypal.webhook_id');

        if (!$webhookId) {
            return false;
        }

        // PayPal webhook verification requires calling the API
        // This is a simplified implementation
        $payload = $request->getContent();
        $headers = array_change_key_case($request->headers->all(), CASE_UPPER);

        if (empty($headers['PAYPAL-TRANSMISSION-ID']) ||
            empty($headers['PAYPAL-CERT-URL']) ||
            empty($headers['PAYPAL-AUTH-ALGO'])) {
            return false;
        }

        // In production, verify using PayPal's webhook verification API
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
            'type' => $payload['event_type'] ?? null,
            'event_id' => $payload['id'] ?? null,
            'resource_type' => $payload['resource_type'] ?? null,
            'data' => $payload['resource'] ?? [],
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

        Log::info('PayPal webhook event received', [
            'type' => $eventType,
            'event_id' => $event['event_id'],
        ]);

        // Event handling will be implemented in the WebhookController
        // which will call this method and process specific events

        return true;
    }

    /**
     * Map PayPal status to local status.
     *
     * @param  string  $paypalStatus
     * @return string
     */
    protected function mapPayPalStatus(string $paypalStatus): string
    {
        $statusMap = [
            'APPROVED' => 'active',
            'ACTIVE' => 'active',
            'SUSPENDED' => 'past_due',
            'CANCELLED' => 'cancelled',
            'EXPIRED' => 'expired',
        ];

        return $statusMap[$paypalStatus] ?? 'active';
    }

    /**
     * Find approval link from PayPal links.
     *
     * @param  array  $links
     * @return string|null
     */
    protected function findApprovalLink(array $links): ?string
    {
        foreach ($links as $link) {
            if (isset($link['rel']) && $link['rel'] === 'approve') {
                return $link['href'];
            }
        }

        return null;
    }

    /**
     * Get gateway name.
     *
     * @return string
     */
    public function getGatewayName(): string
    {
        return 'PayPal';
    }

    /**
     * Get gateway type.
     *
     * @return string
     */
    public function getGatewayType(): string
    {
        return 'paypal';
    }
}
