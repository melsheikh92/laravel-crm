<?php

use Illuminate\Support\Facades\Route;
use Webkul\Tenant\Http\Controllers\Billing\WebhookController;

/**
 * Billing webhook routes (public - called by payment gateways).
 * These routes should be accessible without authentication.
 */
Route::middleware(['api'])->group(function () {
    /**
     * Stripe webhook endpoint.
     *
     * Stripe will send POST requests to this endpoint for subscription events.
     * The webhook is verified using the Stripe signature.
     */
    Route::post(
        config('billing.gateways.stripe.webhook_path', 'billing/webhook/stripe'),
        [WebhookController::class, 'handleStripe']
    )->name('billing.webhook.stripe')
      ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

    /**
     * PayPal webhook endpoint.
     *
     * PayPal will send POST requests to this endpoint for subscription events.
     * The webhook is verified using the PayPal webhook ID.
     */
    Route::post(
        config('billing.gateways.paypal.webhook_path', 'billing/webhook/paypal'),
        [WebhookController::class, 'handlePayPal']
    )->name('billing.webhook.paypal')
      ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
});

/**
 * Billing management routes (requires authentication).
 */
Route::middleware(['web', 'user'])->prefix('admin')->group(function () {
    /**
     * Billing dashboard.
     */
    Route::prefix('billing')->group(function () {
        /**
         * Billing dashboard and subscription management.
         * Routes for subtask 7.4 will be added here.
         */
        Route::get('/', [\Webkul\Tenant\Http\Controllers\Billing\BillingController::class, 'index'])
            ->name('admin.billing.index');

        /**
         * Subscription management.
         */
        Route::prefix('subscription')->group(function () {
            Route::get('/', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'index'])
                ->name('admin.billing.subscription.index');

            Route::get('/plans', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'plans'])
                ->name('admin.billing.subscription.plans');

            Route::post('/upgrade', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'upgrade'])
                ->name('admin.billing.subscription.upgrade');

            Route::post('/downgrade', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'downgrade'])
                ->name('admin.billing.subscription.downgrade');

            Route::post('/cancel', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'cancel'])
                ->name('admin.billing.subscription.cancel');

            Route::post('/resume', [\Webkul\Tenant\Http\Controllers\Billing\SubscriptionController::class, 'resume'])
                ->name('admin.billing.subscription.resume');
        });

        /**
         * Invoice management.
         */
        Route::prefix('invoices')->group(function () {
            Route::get('/', [\Webkul\Tenant\Http\Controllers\Billing\InvoiceController::class, 'index'])
                ->name('admin.billing.invoices.index');

            Route::get('{id}', [\Webkul\Tenant\Http\Controllers\Billing\InvoiceController::class, 'show'])
                ->name('admin.billing.invoices.show');

            Route::get('{id}/download', [\Webkul\Tenant\Http\Controllers\Billing\InvoiceController::class, 'download'])
                ->name('admin.billing.invoices.download');
        });

        /**
         * Payment method management.
         */
        Route::prefix('payment-methods')->group(function () {
            Route::get('/', [\Webkul\Tenant\Http\Controllers\Billing\PaymentMethodController::class, 'index'])
                ->name('admin.billing.payment-methods.index');

            Route::post('/', [\Webkul\Tenant\Http\Controllers\Billing\PaymentMethodController::class, 'store'])
                ->name('admin.billing.payment-methods.store');

            Route::delete('{id}', [\Webkul\Tenant\Http\Controllers\Billing\PaymentMethodController::class, 'destroy'])
                ->name('admin.billing.payment-methods.destroy');

            Route::post('{id}/default', [\Webkul\Tenant\Http\Controllers\Billing\PaymentMethodController::class, 'setDefault'])
                ->name('admin.billing.payment-methods.default');
        });
    });
});
