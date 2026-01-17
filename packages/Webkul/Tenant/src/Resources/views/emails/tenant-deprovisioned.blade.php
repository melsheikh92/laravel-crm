<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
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
            background-color: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert-box p {
            margin: 0;
            color: #991b1b;
        }
        .details {
            background-color: #f9fafb;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .details p {
            margin: 10px 0;
            color: #4b5563;
        }
        .details strong {
            color: #1f2937;
        }
        .footer {
            background-color: #f9fafb;
            padding: 20px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
        }
        .footer a {
            color: #4f46e5;
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ __('tenant::app.emails.tenant-deprovisioned.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.tenant-deprovisioned.greeting', ['company' => $tenant->name]) }}</p>

            <div class="alert-box">
                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.alert') }}</strong></p>
            </div>

            <p>{{ __('tenant::app.emails.tenant-deprovisioned.message') }}</p>

            <div class="details">
                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.reason-label') }}:</strong> {{ $reason }}</p>

                @if($retentionDays)
                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.retention-label') }}:</strong> {{ __('tenant::app.emails.tenant-deprovisioned.retention-days', ['days' => $retentionDays]) }}</p>
                @endif

                @if($deletionDate)
                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.deletion-date-label') }}:</strong> {{ $deletionDate->format('F j, Y') }}</p>
                @endif

                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.company-label') }}:</strong> {{ $tenant->name }}</p>
                <p><strong>{{ __('tenant::app.emails.tenant-deprovisioned.date-label') }}:</strong> {{ now()->format('F j, Y \a\t g:i A') }}</p>
            </div>

            <p>{{ __('tenant::app.emails.tenant-deprovisioned.what-happens') }}</p>

            <ul>
                <li>{{ __('tenant::app.emails.tenant-deprovisioned.step-1') }}</li>
                <li>{{ __('tenant::app.emails.tenant-deprovisioned.step-2') }}</li>
                <li>{{ __('tenant::app.emails.tenant-deprovisioned.step-3') }}</li>
            </ul>

            @if($retentionDays)
            <p>{{ __('tenant::app.emails.tenant-deprovisioned.recovery', ['days' => $retentionDays]) }}</p>
            @endif

            <p>{{ __('tenant::app.emails.tenant-deprovisioned.contact-support', ['email' => $supportEmail]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}</p>
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
