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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            background-color: #ecfdf5;
            border-left: 4px solid #10b981;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .success-box p {
            margin: 0;
            color: #065f46;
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
        .button-container {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            background-color: #10b981;
            color: white !important;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
        }
        .button:hover {
            background-color: #059669;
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
            <h1>{{ __('tenant::app.emails.tenant-reactivated.title') }}</h1>
        </div>

        <div class="content">
            <p>{{ __('tenant::app.emails.tenant-reactivated.greeting', ['company' => $tenant->name]) }}</p>

            <div class="success-box">
                <p><strong>{{ __('tenant::app.emails.tenant-reactivated.success') }}</strong></p>
            </div>

            <p>{{ __('tenant::app.emails.tenant-reactivated.message') }}</p>

            <div class="details">
                <p><strong>{{ __('tenant::app.emails.tenant-reactivated.company-label') }}:</strong> {{ $tenant->name }}</p>
                <p><strong>{{ __('tenant::app.emails.tenant-reactivated.date-label') }}:</strong> {{ now()->format('F j, Y \a\t g:i A') }}</p>
            </div>

            <p>{{ __('tenant::app.emails.tenant-reactivated.login-prompt') }}</p>

            <div class="button-container">
                <a href="{{ $loginUrl }}" class="button">{{ __('tenant::app.emails.tenant-reactivated.login-button') }}</a>
            </div>

            <p style="text-align: center; font-size: 12px; color: #6b7280;">
                {{ __('tenant::app.emails.tenant-reactivated.link-expire') }}
            </p>

            <p>{{ __('tenant::app.emails.tenant-reactivated.contact-support', ['email' => $supportEmail]) }}</p>
        </div>

        <div class="footer">
            <p>{{ __('tenant::app.emails.footer.powered-by') }} {{ config('app.name') }}</p>
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('tenant::app.emails.footer.rights-reserved') }}</p>
        </div>
    </div>
</body>
</html>
