<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .content {
            padding: 30px;
        }
        .alert-box {
            background-color: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert-box strong {
            color: #721c24;
        }
        .info-box {
            background-color: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .info-box strong {
            color: #0c5460;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background-color: #eb3349;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: 600;
        }
        .button:hover {
            background-color: #d62940;
        }
        .info-table {
            width: 100%;
            margin: 20px 0;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .info-table td:first-child {
            font-weight: 600;
            width: 40%;
            color: #495057;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('tenant::app.emails.payment-failed.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.payment-failed.greeting', ['name' => $tenant->name]) }}</p>

            <div class="alert-box">
                <strong>{{ __('tenant::app.emails.payment-failed.alert-title') }}</strong><br>
                {{ __('tenant::app.emails.payment-failed.alert-message') }}
            </div>

            <p>{{ __('tenant::app.emails.payment-failed.message') }}</p>

            <table class="info-table">
                <tr>
                    <td>{{ __('tenant::app.emails.payment-failed.company') }}</td>
                    <td>{{ $tenant->name }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.payment-failed.invoice-number') }}</td>
                    <td>{{ $invoice->invoice_number }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.payment-failed.amount') }}</td>
                    <td>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.payment-failed.grace-period-ends') }}</td>
                    <td><strong>{{ $gracePeriodEndsAt->format('F j, Y') }}</strong></td>
                </tr>
            </table>

            <div class="info-box">
                <strong>{{ __('tenant::app.emails.payment-failed.info-title') }}</strong><br>
                {{ __('tenant::app.emails.payment-failed.info-message') }}
            </div>

            <div style="text-align: center;">
                <a href="{{ url('/billing/payment-methods') }}" class="button">
                    {{ __('tenant::app.emails.payment-failed.update-payment-method') }}
                </a>
            </div>

            <p>{{ __('tenant::app.emails.payment-failed.support', ['email' => config('mail.from.address')]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
            <p>&copy; {{ date('Y') }} {{ $companyName }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
