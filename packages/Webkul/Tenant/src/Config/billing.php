<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Billing Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for payment processing and billing integration.
    | Supports multiple payment gateways and webhook handling.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway
    |--------------------------------------------------------------------------
    |
    | The default payment gateway to use for billing.
    | Supported: 'stripe', 'paypal', 'local'
    |
    */

    'default_gateway' => env('BILLING_DEFAULT_GATEWAY', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for each supported payment gateway.
    |
    */

    'gateways' => [

        'stripe' => [
            /*
             * Stripe API keys
             */
            'key' => env('STRIPE_KEY'),
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),

            /*
             * Stripe webhook endpoint
             */
            'webhook_path' => env('STRIPE_WEBHOOK_PATH', 'billing/webhook/stripe'),

            /*
             * Stripe-specific configuration
             */
            'currency' => env('STRIPE_CURRENCY', 'usd'),
            'locale' => env('STRIPE_LOCALE', 'en'),

            /*
             * Payment method types
             */
            'payment_methods' => [
                'card',
            ],
        ],

        'paypal' => [
            /*
             * PayPal API credentials
             */
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'secret' => env('PAYPAL_SECRET'),
            'webhook_id' => env('PAYPAL_WEBHOOK_ID'),

            /*
             * PayPal mode (sandbox or live)
             */
            'mode' => env('PAYPAL_MODE', 'sandbox'),

            /*
             * PayPal webhook endpoint
             */
            'webhook_path' => env('PAYPAL_WEBHOOK_PATH', 'billing/webhook/paypal'),

            /*
             * PayPal-specific configuration
             */
            'currency' => env('PAYPAL_CURRENCY', 'USD'),
        ],

        'local' => [
            /*
             * Local/manual billing configuration
             * This is for offline payment processing
             */
            'enabled' => env('BILLING_LOCAL_ENABLED', false),
            'instructions' => env('BILLING_LOCAL_INSTRUCTIONS'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for webhook handling from payment gateways.
    |
    */

    'webhooks' => [
        /*
         * Enable webhook processing
         */
        'enabled' => env('BILLING_WEBHOOKS_ENABLED', true),

        /*
         * Webhook middleware
         * CSRF is disabled for webhook routes
         */
        'middleware' => ['api'],

        /*
         * Whether to log webhook events
         */
        'log_events' => env('BILLING_WEBHOOK_LOG', true),

        /*
         * Webhook signature validation
         */
        'verify_signature' => env('BILLING_WEBHOOK_VERIFY_SIGNATURE', true),

        /*
         * Supported webhook events
         */
        'supported_events' => [
            'stripe' => [
                'invoice.payment_succeeded',
                'invoice.payment_failed',
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
                'invoice.created',
            ],
            'paypal' => [
                'PAYMENT.CAPTURE.COMPLETED',
                'PAYMENT.CAPTURE.DENIED',
                'BILLING.SUBSCRIPTION.ACTIVATED',
                'BILLING.SUBSCRIPTION.CANCELLED',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for invoice generation and management.
    |
    */

    'invoices' => [
        /*
         * Invoice prefix
         */
        'prefix' => env('BILLING_INVOICE_PREFIX', 'INV-'),

        /*
         * Invoice number sequence (0 = auto-increment from database)
         */
        'sequence' => env('BILLING_INVOICE_SEQUENCE', 0),

        /*
         * Invoice currency (default to tenant currency if not set)
         */
        'currency' => env('BILLING_INVOICE_CURRENCY', 'USD'),

        /*
         * Invoice due period in days
         */
        'due_days' => env('BILLING_INVOICE_DUE_DAYS', 30),

        /*
         * Generate invoices automatically
         */
        'auto_generate' => env('BILLING_AUTO_GENERATE_INVOICES', true),

        /*
         * Invoice template
         */
        'template' => env('BILLING_INVOICE_TEMPLATE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for subscription management.
    |
    */

    'subscriptions' => [
        /*
         * Default trial period in days
         */
        'trial_days' => env('BILLING_DEFAULT_TRIAL_DAYS', 14),

        /*
         * Grace period in days after subscription expires
         */
        'grace_period_days' => env('BILLING_GRACE_PERIOD_DAYS', 7),

        /*
         * Prorate subscription changes
         */
        'prorate' => env('BILLING_PRORATE', true),

        /*
         * Cancel at period end (instead of immediate)
         */
        'cancel_at_period_end' => env('BILLING_CANCEL_AT_PERIOD_END', true),

        /*
         * Retry failed payment attempts
         */
        'retry_failed_payments' => env('BILLING_RETRY_PAYMENTS', true),

        /*
         * Maximum retry attempts
         */
        'max_retry_attempts' => env('BILLING_MAX_RETRY_ATTEMPTS', 3),

        /*
         * Retry interval in days
         */
        'retry_interval_days' => env('BILLING_RETRY_INTERVAL_DAYS', 3),

        /*
         * Days before expiry to process renewal
         */
        'renewal_days_before' => env('BILLING_RENEWAL_DAYS_BEFORE', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tax Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for tax calculation on invoices.
    |
    */

    'tax' => [
        /*
         * Enable tax calculation
         */
        'enabled' => env('BILLING_TAX_ENABLED', false),

        /*
         * Default tax rate (percentage)
         */
        'rate' => env('BILLING_TAX_RATE', 0),

        /*
         * Tax calculation method (inclusive or exclusive)
         */
        'method' => env('BILLING_TAX_METHOD', 'exclusive'),

        /*
         * Tax ID / VAT number support
         */
        'collect_tax_id' => env('BILLING_COLLECT_TAX_ID', false),

        /*
         * Tax by region (requires integration with tax service)
         */
        'by_region' => env('BILLING_TAX_BY_REGION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency Configuration
    |--------------------------------------------------------------------------
    |
    | Supported currencies for billing.
    |
    */

    'currencies' => [
        'USD' => [
            'name' => 'US Dollar',
            'symbol' => '$',
            'position' => 'before',
        ],
        'EUR' => [
            'name' => 'Euro',
            'symbol' => '€',
            'position' => 'after',
        ],
        'GBP' => [
            'name' => 'British Pound',
            'symbol' => '£',
            'position' => 'before',
        ],
        'JPY' => [
            'name' => 'Japanese Yen',
            'symbol' => '¥',
            'position' => 'before',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Configuration
    |--------------------------------------------------------------------------
    |
    | Email notifications for billing events.
    |
    */

    'notifications' => [
        /*
         * Send invoice email
         */
        'invoice_created' => env('BILLING_NOTIFY_INVOICE_CREATED', true),

        /*
         * Send payment succeeded email
         */
        'payment_succeeded' => env('BILLING_NOTIFY_PAYMENT_SUCCEEDED', true),

        /*
         * Send payment failed email
         */
        'payment_failed' => env('BILLING_NOTIFY_PAYMENT_FAILED', true),

        /*
         * Send subscription expiry warning
         */
        'subscription_expiring' => env('BILLING_NOTIFY_SUBSCRIPTION_EXPIRING', true),

        /*
         * Days before expiry to send warning
         */
        'expiry_warning_days' => env('BILLING_EXPIRY_WARNING_DAYS', 7),
    ],

];
