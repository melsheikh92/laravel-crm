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
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            padding: 40px;
        }
        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
        }
        .message {
            margin-bottom: 30px;
            color: #555;
        }
        .details-box {
            background: #f9fafb;
            border-left: 4px solid #667eea;
            padding: 20px;
            margin: 30px 0;
            border-radius: 4px;
        }
        .details-box h3 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 16px;
            color: #333;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #555;
        }
        .detail-value {
            color: #333;
        }
        .button-container {
            text-align: center;
            margin: 40px 0;
        }
        .button {
            display: inline-block;
            padding: 14px 28px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
        }
        .button:hover {
            background: #5a67d8;
        }
        .trial-info {
            background: #d1fae5;
            color: #065f46;
            padding: 16px;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
        }
        .footer {
            background: #f9fafb;
            padding: 30px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            border-top: 1px solid #e5e7eb;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>{{ trans('tenant::app.emails.welcome.title', ['company' => $tenant->name]) }}</h1>
        </div>

        <div class="content">
            <p class="greeting">
                {{ trans('tenant::app.emails.welcome.greeting', ['name' => $admin->name]) }}
            </p>

            <p class="message">
                {{ trans('tenant::app.emails.welcome.intro') }}
            </p>

            <div class="details-box">
                <h3>{{ trans('tenant::app.emails.welcome.details') }}</h3>

                <div class="detail-row">
                    <span class="detail-label">{{ trans('tenant::app.emails.welcome.company-name') }}:</span>
                    <span class="detail-value">{{ $tenant->name }}</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">{{ trans('tenant::app.emails.welcome.subdomain') }}:</span>
                    <span class="detail-value">{{ $tenant->getUrl() }}</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">{{ trans('tenant::app.emails.welcome.plan') }}:</span>
                    <span class="detail-value">{{ $plan->name }}</span>
                </div>
            </div>

            @if($plan->trial_days)
                <div class="trial-info">
                    {{ trans('tenant::app.emails.welcome.trial-info', ['days' => $plan->trial_days]) }}
                </div>
            @endif

            <p class="message">
                {{ trans('tenant::app.emails.welcome.login') }}
            </p>

            <div class="button-container">
                <a href="{{ $loginUrl }}" class="button">
                    {{ trans('tenant::app.emails.welcome.button') }}
                </a>
            </div>

            <p class="message" style="font-size: 14px; color: #6b7280;">
                {{ trans('tenant::app.emails.welcome.support') }}
            </p>
        </div>

        <div class="footer">
            <p>{{ trans('tenant::app.emails.welcome.footer', ['year' => date('Y'), 'company' => $tenant->name]) }}</p>
        </div>
    </div>
</body>
</html>
