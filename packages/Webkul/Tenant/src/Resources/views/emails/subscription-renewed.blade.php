<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Renewed</title>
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
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        .success-box {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .success-box strong {
            color: #155724;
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
            <h1>{{ __('tenant::app.emails.subscription-renewed.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.subscription-renewed.greeting', ['name' => $tenant->name]) }}</p>

            <div class="success-box">
                <strong>{{ __('tenant::app.emails.subscription-renewed.success-title') }}</strong><br>
                {{ __('tenant::app.emails.subscription-renewed.success-message') }}
            </div>

            <p>{{ __('tenant::app.emails.subscription-renewed.message', ['plan' => $planName]) }}</p>

            <table class="info-table">
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-renewed.company') }}</td>
                    <td>{{ $tenant->name }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-renewed.plan') }}</td>
                    <td>{{ $subscription->plan->name }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-renewed.next-billing-date') }}</td>
                    <td>{{ $nextBillingDate->format('F j, Y') }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-renewed.amount') }}</td>
                    <td>{{ $subscription->plan->currency }} {{ number_format($subscription->plan->price, 2) }}</td>
                </tr>
            </table>

            <p>{{ __('tenant::app.emails.subscription-renewed.footer-message') }}</p>

            <p>{{ __('tenant::app.emails.subscription-renewed.support', ['email' => config('mail.from.address')]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
            <p>&copy; {{ date('Y') }} {{ $companyName }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
