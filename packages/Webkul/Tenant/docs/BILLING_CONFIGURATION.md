# Billing Configuration

This document describes the billing configuration and webhook endpoints for the multi-tenancy support feature.

## Overview

The billing system provides:
- Payment gateway integration (Stripe, PayPal)
- Webhook endpoints for payment events
- Subscription management
- Invoice generation
- Payment method management

## Configuration File

The billing configuration is located at `config/billing.php`. It can be published using:

```bash
php artisan vendor:publish --tag="billing-config"
```

## Environment Variables

### Stripe Configuration

```env
STRIPE_KEY=pk_your_publishable_key
STRIPE_SECRET=sk_your_secret_key
STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret
STRIPE_CURRENCY=usd
STRIPE_LOCALE=en
STRIPE_WEBHOOK_PATH=billing/webhook/stripe
```

### PayPal Configuration

```env
PAYPAL_CLIENT_ID=your_client_id
PAYPAL_SECRET=your_secret
PAYPAL_WEBHOOK_ID=your_webhook_id
PAYPAL_MODE=sandbox
PAYPAL_CURRENCY=USD
PAYPAL_WEBHOOK_PATH=billing/webhook/paypal
```

### General Billing Configuration

```env
BILLING_DEFAULT_GATEWAY=stripe
BILLING_WEBHOOKS_ENABLED=true
BILLING_WEBHOOK_LOG=true
BILLING_WEBHOOK_VERIFY_SIGNATURE=true
```

### Invoice Configuration

```env
BILLING_INVOICE_PREFIX=INV-
BILLING_INVOICE_CURRENCY=USD
BILLING_INVOICE_DUE_DAYS=30
BILLING_AUTO_GENERATE_INVOICES=true
```

### Subscription Configuration

```env
BILLING_DEFAULT_TRIAL_DAYS=14
BILLING_GRACE_PERIOD_DAYS=7
BILLING_PRORATE=true
BILLING_CANCEL_AT_PERIOD_END=true
BILLING_RETRY_PAYMENTS=true
BILLING_MAX_RETRY_ATTEMPTS=3
BILLING_RETRY_INTERVAL_DAYS=3
```

## Webhook Endpoints

### Stripe Webhook

**Endpoint:** `POST /billing/webhook/stripe`

This endpoint receives webhook events from Stripe. Configure this URL in your Stripe dashboard:
```
https://your-domain.com/billing/webhook/stripe
```

**Supported Events:**
- `invoice.payment_succeeded` - Payment successful
- `invoice.payment_failed` - Payment failed
- `customer.subscription.created` - Subscription created
- `customer.subscription.updated` - Subscription updated
- `customer.subscription.deleted` - Subscription cancelled
- `invoice.created` - Invoice created

### PayPal Webhook

**Endpoint:** `POST /billing/webhook/paypal`

This endpoint receives webhook events from PayPal. Configure this URL in your PayPal developer dashboard:
```
https://your-domain.com/billing/webhook/paypal
```

**Supported Events:**
- `PAYMENT.CAPTURE.COMPLETED` - Payment successful
- `PAYMENT.CAPTURE.DENIED` - Payment failed
- `BILLING.SUBSCRIPTION.ACTIVATED` - Subscription activated
- `BILLING.SUBSCRIPTION.CANCELLED` - Subscription cancelled

## Payment Gateway Setup

### Stripe Setup

1. Create a Stripe account at https://stripe.com
2. Get your API keys from the Stripe Dashboard
3. Create a webhook endpoint in Stripe Dashboard:
   - URL: `https://your-domain.com/billing/webhook/stripe`
   - Events: Select all subscription and invoice events
4. Copy the webhook signing secret and add to `.env` as `STRIPE_WEBHOOK_SECRET`

### PayPal Setup

1. Create a PayPal developer account at https://developer.paypal.com
2. Create a REST API app in the dashboard
3. Get your Client ID and Secret
4. Create a webhook endpoint in PayPal Developer Dashboard:
   - URL: `https://your-domain.com/billing/webhook/paypal`
   - Events: Select all subscription and payment events
5. Copy the webhook ID and add to `.env` as `PAYPAL_WEBHOOK_ID`

## Service Providers

The billing system is registered via `BillingServiceProvider` which:
- Loads billing routes
- Publishes configuration
- Registers service classes (BillingService, PaymentGatewayManager, InvoiceService)
- Loads language files and views

## Routes

### Public Webhook Routes (No Authentication)
- `POST /billing/webhook/stripe` - Stripe webhooks
- `POST /billing/webhook/paypal` - PayPal webhooks

### Protected Billing Routes (Require Authentication)
- `GET /admin/billing` - Billing dashboard
- `GET /admin/billing/subscription` - Subscription details
- `POST /admin/billing/subscription/upgrade` - Upgrade plan
- `POST /admin/billing/subscription/downgrade` - Downgrade plan
- `POST /admin/billing/subscription/cancel` - Cancel subscription
- `POST /admin/billing/subscription/resume` - Resume subscription
- `GET /admin/billing/invoices` - List invoices
- `GET /admin/billing/invoices/{id}` - View invoice
- `GET /admin/billing/invoices/{id}/download` - Download PDF
- `GET /admin/billing/payment-methods` - List payment methods
- `POST /admin/billing/payment-methods` - Add payment method
- `DELETE /admin/billing/payment-methods/{id}` - Remove payment method
- `POST /admin/billing/payment-methods/{id}/default` - Set default

## Implementation Status

### Subtask 7.1 - Completed ✓
- ✅ config/billing.php created
- ✅ Payment gateway configuration
- ✅ Webhook routes defined
- ✅ Billing service provider created

### Subtask 7.2 - Pending
- Invoices table migration
- Invoice model and service

### Subtask 7.3 - Pending
- Payment gateway adapter implementation
- Webhook handler implementation
- Integration with Stripe/PayPal APIs

### Subtask 7.4 - Pending
- Billing dashboard UI
- Subscription management interface
- Invoice viewing interface
- Payment method management

### Subtask 7.5 - Pending
- Subscription lifecycle management
- Trial period handling
- Auto-renewal logic
- Cancellation flow
- Grace period handling

## Testing

Test webhooks locally using tools like:
- Stripe CLI: `stripe listen --forward-to localhost/billing/webhook/stripe`
- ngrok: For exposing local server to internet

## Security

- Webhook signature verification is enabled by default
- Set `BILLING_WEBHOOK_VERIFY_SIGNATURE=true` in production
- Webhook routes are exempt from CSRF protection (required by payment gateways)
- All billing management routes require authentication

## Troubleshooting

### Webhooks not being received
1. Check `BILLING_WEBHOOKS_ENABLED=true`
2. Verify webhook URL in payment gateway dashboard
3. Check server logs: `storage/logs/laravel.log`
4. Test webhook signature verification

### Payment gateway errors
1. Verify API credentials in `.env`
2. Check payment gateway dashboard for error details
3. Ensure webhook secret is correct
4. Test API connection using gateway's test tools

## Support

For issues related to:
- **Stripe**: https://stripe.com/docs
- **PayPal**: https://developer.paypal.com/docs/
- **Billing System**: Check future documentation in subtasks 7.2-7.5
