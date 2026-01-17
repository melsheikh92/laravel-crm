<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Expired</title>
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
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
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
        .button {
            display: inline-block;
            padding: 12px 30px;
            background-color: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: 600;
        }
        .button:hover {
            background-color: #5568d3;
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
            <h1>{{ __('tenant::app.emails.subscription-expired.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.subscription-expired.greeting', ['name' => $tenant->name]) }}</p>

            <div class="alert-box">
                <strong>{{ __('tenant::app.emails.subscription-expired.alert-title') }}</strong><br>
                {{ __('tenant::app.emails.subscription-expired.alert-message') }}
            </div>

            <p>{{ __('tenant::app.emails.subscription-expired.message') }}</p>

            <table class="info-table">
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-expired.company') }}</td>
                    <td>{{ $tenant->name }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-expired.plan') }}</td>
                    <td>{{ $subscription->plan->name }}</td>
                </tr>
                @if($subscription->ends_at)
                <tr>
                    <td>{{ __('tenant::app.emails.subscription-expired.expiry-date') }}</td>
                    <td>{{ $subscription->ends_at->format('F j, Y') }}</td>
                </tr>
                @endif
            </table>

            <p>{{ __('tenant::app.emails.subscription-expired.next-steps-title') }}</p>
            <ul>
                <li>{{ __('tenant::app.emails.subscription-expired.step-1') }}</li>
                <li>{{ __('tenant::app.emails.subscription-expired.step-2') }}</li>
                <li>{{ __('tenant::app.emails.subscription-expired.step-3') }}</li>
            </ul>

            <div style="text-align: center;">
                <a href="{{ url('/billing/subscription/plans') }}" class="button">
                    {{ __('tenant::app.emails.subscription-expired.reactivate-button') }}
                </a>
            </div>

            <p>{{ __('tenant::app.emails.subscription-expired.data-retention') }}</p>

            <p>{{ __('tenant::app.emails.subscription-expired.support', ['email' => config('mail.from.address')]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
            <p>&copy; {{ date('Y') }} {{ $companyName }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
