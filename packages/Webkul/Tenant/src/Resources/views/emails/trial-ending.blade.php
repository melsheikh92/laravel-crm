<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trial Ending Soon</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .warning-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning-box strong {
            color: #856404;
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
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('tenant::app.emails.trial-ending.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.trial-ending.greeting', ['name' => $tenant->name]) }}</p>

            <div class="warning-box">
                <strong>{{ __('tenant::app.emails.trial-ending.warning-title') }}</strong><br>
                {{ __('tenant::app.emails.trial-ending.warning-message', ['days' => $daysRemaining]) }}
            </div>

            <p>{{ __('tenant::app.emails.trial-ending.message') }}</p>

            <table class="info-table">
                <tr>
                    <td>{{ __('tenant::app.emails.trial-ending.company') }}</td>
                    <td>{{ $tenant->name }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.trial-ending.trial-end-date') }}</td>
                    <td>{{ $trialEndDate->format('F j, Y') }}</td>
                </tr>
                <tr>
                    <td>{{ __('tenant::app.emails.trial-ending.days-remaining') }}</td>
                    <td><strong>{{ $daysRemaining }} {{ __('tenant::app.emails.trial-ending.days') }}</strong></td>
                </tr>
            </table>

            <p>{{ __('tenant::app.emails.trial-ending.next-steps-title') }}</p>
            <ul>
                <li>{{ __('tenant::app.emails.trial-ending.step-1') }}</li>
                <li>{{ __('tenant::app.emails.trial-ending.step-2') }}</li>
                <li>{{ __('tenant::app.emails.trial-ending.step-3') }}</li>
            </ul>

            <div style="text-align: center;">
                <a href="{{ url('/billing/subscription') }}" class="button">
                    {{ __('tenant::app.emails.trial-ending.view-subscription') }}
                </a>
            </div>

            <p>{{ __('tenant::app.emails.trial-ending.support', ['email' => config('mail.from.address')]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
            <p>&copy; {{ date('Y') }} {{ $companyName }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
