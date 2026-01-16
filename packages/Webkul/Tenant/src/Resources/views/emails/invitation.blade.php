<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ trans('tenant::app.emails.invitation.title') }}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #2c3e50;">
            {{ trans('tenant::app.emails.invitation.greeting', ['name' => $invitation->name ?: 'there']) }}
        </h2>

        <p>
            {{ trans('tenant::app.emails.invitation.intro', ['company' => $tenant->name]) }}
        </p>

        <p>
            {{ trans('tenant::app.emails.invitation.body') }}
        </p>

        <div style="margin: 30px 0;">
            <a href="{{ $acceptUrl }}" style="background-color: #3498db; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                {{ trans('tenant::app.emails.invitation.button') }}
            </a>
        </div>

        <p style="font-size: 14px; color: #7f8c8d;">
            {{ trans('tenant::app.emails.invitation.expiry', ['days' => config('tenant.invitation.expiration_days', 7)]) }}
        </p>

        <p style="font-size: 14px; color: #7f8c8d;">
            Or copy and paste this link into your browser:<br>
            <a href="{{ $acceptUrl }}" style="color: #3498db;">{{ $acceptUrl }}</a>
        </p>

        <hr style="margin: 30px 0; border: none; border-top: 1px solid #ecf0f1;">

        <p style="font-size: 12px; color: #95a5a6;">
            {{ trans('tenant::app.emails.invitation.footer', ['company' => $tenant->name]) }}
        </p>
    </div>
</body>
</html>
