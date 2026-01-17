<?php

namespace Webkul\Tenant\Services;

use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Subscription Lifecycle Service
 *
 * Manages subscription lifecycle including trials, renewals, cancellations,
 * and grace periods for failed payments.
 */
class SubscriptionLifecycleService
{
    /**
     * Billing service instance.
     *
     * @var \Webkul\Tenant\Services\BillingService
     */
    protected BillingService $billingService;

    /**
     * Invoice service instance.
     *
     * @var \Webkul\Tenant\Services\InvoiceService
     */
    protected InvoiceService $invoiceService;

    /**
     * Payment gateway manager instance.
     *
     * @var \Webkul\Tenant\Services\PaymentGatewayManager
     */
    protected PaymentGatewayManager $gatewayManager;

    /**
     * Create a new service instance.
     */
    public function __construct(
        BillingService $billingService,
        InvoiceService $invoiceService,
        PaymentGatewayManager $gatewayManager
    ) {
        $this->billingService = $billingService;
        $this->invoiceService = $invoiceService;
        $this->gatewayManager = $gatewayManager;
    }

    /**
     * Convert trial subscription to active.
     *
     * @param  int  $subscriptionId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function convertTrialToActive(int $subscriptionId): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::with('plan', 'tenant')
                ->findOrFail($subscriptionId);

            if (!$subscription->isOnTrial()) {
                throw new Exception('Subscription is not on trial');
            }

            // Generate first invoice for the paid period
            $invoice = $this->invoiceService->generateInvoice($subscription->id);

            // Update subscription status
            $subscription->update([
                'status' => 'active',
                'ends_at' => $this->calculateSubscriptionEndDate($subscription->plan),
            ]);

            DB::commit();

            Log::info('Trial subscription converted to active', [
                'subscription_id' => $subscription->id,
                'tenant_id' => $subscription->tenant_id,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to convert trial to active', [
                'subscription_id' => $subscriptionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Process subscription renewal.
     *
     * @param  int  $subscriptionId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function renewSubscription(int $subscriptionId): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::with('plan', 'tenant', 'paymentMethod')
                ->findOrFail($subscriptionId);

            // Check if subscription can be renewed
            if ($subscription->isCancelled() || $subscription->status === 'expired') {
                throw new Exception('Cannot renew cancelled or expired subscription');
            }

            // Check if auto-renewal is disabled
            if ($subscription->isAutoRenewalDisabled()) {
                Log::info('Auto-renewal disabled for subscription', [
                    'subscription_id' => $subscription->id,
                ]);
                return $subscription;
            }

            // Generate invoice for new billing period
            $invoice = $this->invoiceService->generateInvoice($subscription->id);

            // Attempt to charge the payment method
            try {
                $gateway = $this->gatewayManager->getGateway($subscription->gateway_type);
                $paymentResult = $gateway->chargePaymentMethod(
                    $subscription->paymentMethod->gateway_payment_method_id,
                    $invoice->total * 100, // Convert to cents
                    $subscription->tenant->currency ?? 'USD',
                    [
                        'description' => "Subscription renewal - {$subscription->plan->name}",
                        'metadata' => [
                            'subscription_id' => $subscription->id,
                            'invoice_id' => $invoice->id,
                        ],
                    ]
                );

                // Mark invoice as paid
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => Carbon::now(),
                ]);

                // Extend subscription end date
                $subscription->update([
                    'status' => 'active',
                    'ends_at' => $this->calculateSubscriptionEndDate($subscription->plan),
                    'payment_failure_count' => 0, // Reset failure count
                ]);

                DB::commit();

                Log::info('Subscription renewed successfully', [
                    'subscription_id' => $subscription->id,
                    'tenant_id' => $subscription->tenant_id,
                    'new_ends_at' => $subscription->ends_at,
                ]);

                return $subscription;
            } catch (Exception $paymentError) {
                // Handle payment failure
                return $this->handlePaymentFailure($subscription, $invoice, $paymentError);
            }
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to renew subscription', [
                'subscription_id' => $subscriptionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Handle payment failure with grace period.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @param  \Webkul\Tenant\Models\Invoice  $invoice
     * @param  \Exception  $paymentError
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    protected function handlePaymentFailure(
        TenantSubscription $subscription,
        Invoice $invoice,
        Exception $paymentError
    ): TenantSubscription {
        $gracePeriodDays = config('billing.subscriptions.grace_period_days', 7);
        $maxRetryAttempts = config('billing.subscriptions.max_retry_attempts', 3);
        $failureCount = ($subscription->payment_failure_count ?? 0) + 1;

        // Update invoice status
        $invoice->update([
            'status' => 'failed',
        ]);

        // Calculate grace period end date
        $gracePeriodEndsAt = Carbon::now()->addDays($gracePeriodDays);

        // Update subscription with failure information
        $subscription->update([
            'status' => 'past_due',
            'payment_failure_count' => $failureCount,
            'grace_period_ends_at' => $gracePeriodEndsAt,
        ]);

        Log::warning('Subscription payment failed', [
            'subscription_id' => $subscription->id,
            'tenant_id' => $subscription->tenant_id,
            'failure_count' => $failureCount,
            'max_retries' => $maxRetryAttempts,
            'grace_period_ends' => $gracePeriodEndsAt,
            'error' => $paymentError->getMessage(),
        ]);

        // Check if max retry attempts reached
        if ($failureCount >= $maxRetryAttempts) {
            // Cancel subscription after max retries
            $subscription->update([
                'status' => 'expired',
            ]);

            Log::error('Subscription expired due to max payment failures', [
                'subscription_id' => $subscription->id,
                'tenant_id' => $subscription->tenant_id,
                'failure_count' => $failureCount,
            ]);
        }

        return $subscription;
    }

    /**
     * Cancel trial subscription.
     *
     * @param  int  $subscriptionId
     * @param  bool  $atPeriodEnd
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function cancelTrialSubscription(int $subscriptionId, bool $atPeriodEnd = false): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::findOrFail($subscriptionId);

            if (!$subscription->isOnTrial()) {
                throw new Exception('Subscription is not on trial');
            }

            // For trials, we typically cancel immediately
            if (!$atPeriodEnd) {
                $subscription->update([
                    'status' => 'cancelled',
                    'trial_ends_at' => Carbon::now(), // End trial immediately
                ]);
            } else {
                // Cancel at end of trial period
                $subscription->update([
                    'gateway_data' => array_merge($subscription->gateway_data ?? [], [
                        'cancel_at_period_end' => true,
                    ]),
                ]);
            }

            DB::commit();

            Log::info('Trial subscription cancelled', [
                'subscription_id' => $subscription->id,
                'tenant_id' => $subscription->tenant_id,
                'at_period_end' => $atPeriodEnd,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to cancel trial subscription', [
                'subscription_id' => $subscriptionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Check and process subscriptions ending trial.
     *
     * @return int Number of subscriptions processed
     */
    public function processEndingTrials(): int
    {
        $warningDays = config('billing.notifications.expiry_warning_days', 7);
        $processed = 0;

        // Find trials ending within warning period
        $endingTrials = TenantSubscription::where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->whereBetween('trial_ends_at', [
                Carbon::now(),
                Carbon::now()->addDays($warningDays),
            ])
            ->with('tenant', 'plan')
            ->get();

        foreach ($endingTrials as $subscription) {
            try {
                // Check if trial ends today
                if ($subscription->trial_ends_at->isToday()) {
                    // Convert trial to active
                    $this->convertTrialToActive($subscription->id);
                    $processed++;
                } elseif ($subscription->trial_ends_at->diffInDays(Carbon::now()) <= $warningDays) {
                    // Send trial ending warning notification
                    // This would trigger an email notification
                    Log::info('Trial ending soon', [
                        'subscription_id' => $subscription->id,
                        'tenant_id' => $subscription->tenant_id,
                        'days_remaining' => $subscription->trial_ends_at->diffInDays(Carbon::now()),
                    ]);
                    $processed++;
                }
            } catch (Exception $e) {
                Log::error('Failed to process ending trial', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $processed;
    }

    /**
     * Check and process subscriptions due for renewal.
     *
     * @return int Number of subscriptions processed
     */
    public function processDueRenewals(): int
    {
        $renewalDays = config('billing.subscriptions.renewal_days_before', 3);
        $processed = 0;

        // Find active subscriptions ending soon
        $expiringSubscriptions = TenantSubscription::where('status', 'active')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [
                Carbon::now(),
                Carbon::now()->addDays($renewalDays),
            ])
            ->whereDoesntHave('gateway_data', function ($query) {
                $query->where('cancel_at_period_end', true);
            })
            ->with('tenant', 'plan', 'paymentMethod')
            ->get();

        foreach ($expiringSubscriptions as $subscription) {
            try {
                // Renew subscription
                $this->renewSubscription($subscription->id);
                $processed++;
            } catch (Exception $e) {
                Log::error('Failed to process renewal', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $processed;
    }

    /**
     * Check and process subscriptions in grace period.
     *
     * @return int Number of subscriptions processed
     */
    public function processGracePeriodExpirations(): int
    {
        $processed = 0;

        // Find subscriptions in grace period that have expired
        $expiredGracePeriods = TenantSubscription::where('status', 'past_due')
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<=', Carbon::now())
            ->get();

        foreach ($expiredGracePeriods as $subscription) {
            try {
                $subscription->update([
                    'status' => 'expired',
                ]);

                Log::info('Subscription expired after grace period', [
                    'subscription_id' => $subscription->id,
                    'tenant_id' => $subscription->tenant_id,
                ]);

                $processed++;
            } catch (Exception $e) {
                Log::error('Failed to expire grace period subscription', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $processed;
    }

    /**
     * Retry failed payment for subscription.
     *
     * @param  int  $subscriptionId
     * @return \Webkul\Tenant\Models\TenantSubscription
     */
    public function retryFailedPayment(int $subscriptionId): TenantSubscription
    {
        try {
            DB::beginTransaction();

            $subscription = TenantSubscription::with('tenant', 'plan', 'paymentMethod')
                ->findOrFail($subscriptionId);

            if ($subscription->status !== 'past_due') {
                throw new Exception('Subscription is not in past_due status');
            }

            // Find the failed invoice
            $failedInvoice = Invoice::where('subscription_id', $subscription->id)
                ->where('status', 'failed')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$failedInvoice) {
                throw new Exception('No failed invoice found');
            }

            // Attempt payment again
            $gateway = $this->gatewayManager->getGateway($subscription->gateway_type);
            $paymentResult = $gateway->chargePaymentMethod(
                $subscription->paymentMethod->gateway_payment_method_id,
                $failedInvoice->total * 100,
                $subscription->tenant->currency ?? 'USD',
                [
                    'description' => "Subscription payment retry - {$subscription->plan->name}",
                    'metadata' => [
                        'subscription_id' => $subscription->id,
                        'invoice_id' => $failedInvoice->id,
                        'retry' => true,
                    ],
                ]
            );

            // Update invoice
            $failedInvoice->update([
                'status' => 'paid',
                'paid_at' => Carbon::now(),
            ]);

            // Reset subscription status
            $subscription->update([
                'status' => 'active',
                'payment_failure_count' => 0,
                'grace_period_ends_at' => null,
                'ends_at' => $this->calculateSubscriptionEndDate($subscription->plan),
            ]);

            DB::commit();

            Log::info('Failed payment retried successfully', [
                'subscription_id' => $subscription->id,
                'tenant_id' => $subscription->tenant_id,
                'invoice_id' => $failedInvoice->id,
            ]);

            return $subscription;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to retry payment', [
                'subscription_id' => $subscriptionId,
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
     * Check if subscription has auto-renewal disabled.
     *
     * @param  \Webkul\Tenant\Models\TenantSubscription  $subscription
     * @return bool
     */
    protected function isAutoRenewalDisabled(TenantSubscription $subscription): bool
    {
        return isset($subscription->gateway_data['cancel_at_period_end'])
            && $subscription->gateway_data['cancel_at_period_end'] === true;
    }
}
