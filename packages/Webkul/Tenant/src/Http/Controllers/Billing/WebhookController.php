<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Webkul\Tenant\Services\PaymentGatewayManager;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\Invoice;
use App\Http\Controllers\Controller;

/**
 * Webhook Controller
 *
 * Handles incoming webhooks from payment gateways (Stripe, PayPal, etc.).
 * These webhooks notify the application of subscription and payment events.
 */
class WebhookController extends Controller
{
    /**
     * Payment gateway manager instance.
     *
     * @var \Webkul\Tenant\Services\PaymentGatewayManager
     */
    protected PaymentGatewayManager $gatewayManager;

    /**
     * Create a new WebhookController instance.
     */
    public function __construct(PaymentGatewayManager $gatewayManager)
    {
        $this->gatewayManager = $gatewayManager;
    }

    /**
     * Handle Stripe webhook.
     *
     * Processes webhook events from Stripe related to subscriptions and payments.
     * Verifies the webhook signature to ensure authenticity.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleStripe(Request $request): JsonResponse
    {
        try {
            // Get Stripe adapter
            $adapter = $this->gatewayManager->getGateway('stripe');

            // Verify webhook signature
            if (!$adapter->verifyWebhookSignature($request)) {
                Log::warning('Stripe webhook signature verification failed', [
                    'ip' => $request->ip(),
                ]);

                return response()->json(['error' => 'Invalid signature'], 401);
            }

            // Parse webhook event
            $event = $adapter->parseWebhookEvent($request);

            // Log event if configured
            if (config('billing.webhooks.log_events', true)) {
                Log::info('Stripe webhook event received', [
                    'type' => $event['type'],
                    'event_id' => $event['event_id'],
                ]);
            }

            // Process specific event types
            $this->processStripeEvent($event);

            return response()->json(['message' => 'Webhook processed successfully'], 200);
        } catch (\Exception $e) {
            Log::error('Error processing Stripe webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Process Stripe webhook event.
     *
     * @param  array  $event
     * @return void
     */
    protected function processStripeEvent(array $event): void
    {
        $eventType = $event['type'];
        $data = $event['data'];

        switch ($eventType) {
            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $this->handleStripeSubscriptionUpdated($data);
                break;

            case 'customer.subscription.deleted':
                $this->handleStripeSubscriptionDeleted($data);
                break;

            case 'invoice.payment_succeeded':
                $this->handleStripePaymentSucceeded($data);
                break;

            case 'invoice.payment_failed':
                $this->handleStripePaymentFailed($data);
                break;

            case 'invoice.created':
                $this->handleStripeInvoiceCreated($data);
                break;

            default:
                Log::info('Unhandled Stripe webhook event', ['type' => $eventType]);
                break;
        }
    }

    /**
     * Handle Stripe subscription updated event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handleStripeSubscriptionUpdated(array $data): void
    {
        $gatewaySubscriptionId = $data['id'] ?? null;

        if (!$gatewaySubscriptionId) {
            return;
        }

        $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
            ->where('gateway_type', 'stripe')
            ->first();

        if (!$subscription) {
            Log::warning('Subscription not found for Stripe webhook', [
                'gateway_subscription_id' => $gatewaySubscriptionId,
            ]);
            return;
        }

        // Update subscription status
        $statusMap = [
            'trialing' => 'trial',
            'active' => 'active',
            'past_due' => 'past_due',
            'canceled' => 'cancelled',
            'unpaid' => 'expired',
        ];

        $status = $statusMap[$data['status']] ?? $subscription->status;

        $subscription->update([
            'status' => $status,
            'gateway_data' => $data,
        ]);

        Log::info('Subscription updated via Stripe webhook', [
            'subscription_id' => $subscription->id,
            'status' => $status,
        ]);
    }

    /**
     * Handle Stripe subscription deleted event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handleStripeSubscriptionDeleted(array $data): void
    {
        $gatewaySubscriptionId = $data['id'] ?? null;

        if (!$gatewaySubscriptionId) {
            return;
        }

        $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
            ->where('gateway_type', 'stripe')
            ->first();

        if (!$subscription) {
            return;
        }

        $subscription->update([
            'status' => 'cancelled',
            'gateway_data' => $data,
        ]);

        Log::info('Subscription cancelled via Stripe webhook', [
            'subscription_id' => $subscription->id,
        ]);
    }

    /**
     * Handle Stripe payment succeeded event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handleStripePaymentSucceeded(array $data): void
    {
        $gatewaySubscriptionId = $data['subscription'] ?? null;
        $invoiceId = $data['id'] ?? null;

        if ($gatewaySubscriptionId) {
            $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
                ->where('gateway_type', 'stripe')
                ->first();

            if ($subscription && $subscription->status === 'past_due') {
                $subscription->update(['status' => 'active']);
            }
        }

        if ($invoiceId) {
            $invoice = Invoice::where('metadata->stripe_invoice_id', $invoiceId)->first();

            if ($invoice && !$invoice->isPaid()) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'metadata' => array_merge($invoice->metadata ?? [], ['stripe_data' => $data]),
                ]);
            }
        }

        Log::info('Payment succeeded via Stripe webhook', [
            'gateway_subscription_id' => $gatewaySubscriptionId,
            'invoice_id' => $invoiceId,
        ]);
    }

    /**
     * Handle Stripe payment failed event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handleStripePaymentFailed(array $data): void
    {
        $gatewaySubscriptionId = $data['subscription'] ?? null;

        if ($gatewaySubscriptionId) {
            $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
                ->where('gateway_type', 'stripe')
                ->first();

            if ($subscription) {
                $subscription->update(['status' => 'past_due']);

                Log::warning('Payment failed via Stripe webhook', [
                    'subscription_id' => $subscription->id,
                ]);
            }
        }
    }

    /**
     * Handle Stripe invoice created event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handleStripeInvoiceCreated(array $data): void
    {
        // Invoice creation can be handled here if needed
        Log::info('Invoice created via Stripe webhook', [
            'invoice_id' => $data['id'] ?? null,
        ]);
    }

    /**
     * Handle PayPal webhook.
     *
     * Processes webhook events from PayPal related to subscriptions and payments.
     * Verifies the webhook to ensure authenticity.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handlePayPal(Request $request): JsonResponse
    {
        try {
            // Get PayPal adapter
            $adapter = $this->gatewayManager->getGateway('paypal');

            // Verify webhook
            if (!$adapter->verifyWebhookSignature($request)) {
                Log::warning('PayPal webhook verification failed', [
                    'ip' => $request->ip(),
                ]);

                return response()->json(['error' => 'Invalid webhook'], 401);
            }

            // Parse webhook event
            $event = $adapter->parseWebhookEvent($request);

            // Log event if configured
            if (config('billing.webhooks.log_events', true)) {
                Log::info('PayPal webhook event received', [
                    'type' => $event['type'],
                    'event_id' => $event['event_id'],
                ]);
            }

            // Process specific event types
            $this->processPayPalEvent($event);

            return response()->json(['message' => 'Webhook processed successfully'], 200);
        } catch (\Exception $e) {
            Log::error('Error processing PayPal webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Process PayPal webhook event.
     *
     * @param  array  $event
     * @return void
     */
    protected function processPayPalEvent(array $event): void
    {
        $eventType = $event['type'];
        $data = $event['data'];

        switch ($eventType) {
            case 'BILLING.SUBSCRIPTION.ACTIVATED':
            case 'BILLING.SUBSCRIPTION.UPDATED':
                $this->handlePayPalSubscriptionUpdated($data);
                break;

            case 'BILLING.SUBSCRIPTION.CANCELLED':
                $this->handlePayPalSubscriptionCancelled($data);
                break;

            case 'PAYMENT.CAPTURE.COMPLETED':
                $this->handlePayPalPaymentCompleted($data);
                break;

            case 'PAYMENT.CAPTURE.DENIED':
                $this->handlePayPalPaymentDenied($data);
                break;

            default:
                Log::info('Unhandled PayPal webhook event', ['type' => $eventType]);
                break;
        }
    }

    /**
     * Handle PayPal subscription updated event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handlePayPalSubscriptionUpdated(array $data): void
    {
        $gatewaySubscriptionId = $data['id'] ?? null;

        if (!$gatewaySubscriptionId) {
            return;
        }

        $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
            ->where('gateway_type', 'paypal')
            ->first();

        if (!$subscription) {
            Log::warning('Subscription not found for PayPal webhook', [
                'gateway_subscription_id' => $gatewaySubscriptionId,
            ]);
            return;
        }

        // Update subscription status
        $statusMap = [
            'APPROVED' => 'active',
            'ACTIVE' => 'active',
            'SUSPENDED' => 'past_due',
            'CANCELLED' => 'cancelled',
            'EXPIRED' => 'expired',
        ];

        $status = $statusMap[$data['status']] ?? $subscription->status;

        $subscription->update([
            'status' => $status,
            'gateway_data' => $data,
        ]);

        Log::info('Subscription updated via PayPal webhook', [
            'subscription_id' => $subscription->id,
            'status' => $status,
        ]);
    }

    /**
     * Handle PayPal subscription cancelled event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handlePayPalSubscriptionCancelled(array $data): void
    {
        $gatewaySubscriptionId = $data['id'] ?? null;

        if (!$gatewaySubscriptionId) {
            return;
        }

        $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
            ->where('gateway_type', 'paypal')
            ->first();

        if (!$subscription) {
            return;
        }

        $subscription->update([
            'status' => 'cancelled',
            'gateway_data' => $data,
        ]);

        Log::info('Subscription cancelled via PayPal webhook', [
            'subscription_id' => $subscription->id,
        ]);
    }

    /**
     * Handle PayPal payment completed event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handlePayPalPaymentCompleted(array $data): void
    {
        $gatewaySubscriptionId = $data['billing_agreement_id'] ?? null;

        if ($gatewaySubscriptionId) {
            $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
                ->where('gateway_type', 'paypal')
                ->first();

            if ($subscription && $subscription->status === 'past_due') {
                $subscription->update(['status' => 'active']);
            }
        }

        Log::info('Payment completed via PayPal webhook', [
            'gateway_subscription_id' => $gatewaySubscriptionId,
        ]);
    }

    /**
     * Handle PayPal payment denied event.
     *
     * @param  array  $data
     * @return void
     */
    protected function handlePayPalPaymentDenied(array $data): void
    {
        $gatewaySubscriptionId = $data['billing_agreement_id'] ?? null;

        if ($gatewaySubscriptionId) {
            $subscription = TenantSubscription::where('gateway_subscription_id', $gatewaySubscriptionId)
                ->where('gateway_type', 'paypal')
                ->first();

            if ($subscription) {
                $subscription->update(['status' => 'past_due']);

                Log::warning('Payment denied via PayPal webhook', [
                    'subscription_id' => $subscription->id,
                ]);
            }
        }
    }
}
