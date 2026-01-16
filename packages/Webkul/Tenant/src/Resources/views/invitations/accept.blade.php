<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ trans('tenant::app.invitation.accept-title') }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 500px;
            margin: 40px auto;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #34495e;
        }
        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        input:focus {
            outline: none;
            border-color: #3498db;
        }
        .error {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 5px;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
        }
        button:hover {
            background-color: #2980b9;
        }
        .info-box {
            background-color: #ecf0f1;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #2c3e50;
        }
        .errors {
            background-color: #fadbd8;
            border-left: 4px solid #e74c3c;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .errors ul {
            margin: 10px 0 0 0;
            padding-left: 20px;
        }
        .errors li {
            color: #c0392b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            {{ $tenant->name }}
        </div>

        <h2 style="text-align: center; color: #2c3e50; margin-bottom: 30px;">
            {{ trans('tenant::app.invitation.accept-title') }}
        </h2>

        <div class="info-box">
            <strong>{{ trans('tenant::app.invitation.invited-email') }}:</strong> {{ $invitation->email }}<br>
            <strong>{{ trans('tenant::app.invitation.role') }}:</strong> {{ $invitation->role->name ?? 'N/A' }}
        </div>

        <form id="accept-form" method="POST" action="{{ route('tenant.invitation.accept', $invitation->token) }}">
            @csrf
            <div id="errors" class="errors" style="display: none;">
                <ul id="error-list"></ul>
            </div>

            <div class="form-group">
                <label for="name">{{ trans('tenant::app.invitation.your-name') }}</label>
                <input type="text"
                       id="name"
                       name="name"
                       value="{{ $invitation->name }}"
                       required
                       placeholder="{{ trans('tenant::app.invitation.name-placeholder') }}">
                <div id="name-error" class="error"></div>
            </div>

            <div class="form-group">
                <label for="password">{{ trans('tenant::app.invitation.create-password') }}</label>
                <input type="password"
                       id="password"
                       name="password"
                       required
                       minlength="6"
                       placeholder="{{ trans('tenant::app.invitation.password-placeholder') }}">
                <div id="password-error" class="error"></div>
            </div>

            <div class="form-group">
                <label for="password_confirmation">{{ trans('tenant::app.invitation.confirm-password') }}</label>
                <input type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       required
                       placeholder="{{ trans('tenant::app.invitation.confirm-password-placeholder') }}">
                <div id="password_confirmation-error" class="error"></div>
            </div>

            <button type="submit">
                {{ trans('tenant::app.invitation.accept-button') }}
            </button>
        </form>

        <p style="text-align: center; margin-top: 20px; font-size: 14px; color: #7f8c8d;">
            {{ trans('tenant::app.invitation.login-hint') }}
        </p>
    </div>

    <script>
        document.getElementById('accept-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            // Clear previous errors
            document.querySelectorAll('.error').forEach(el => el.textContent = '');
            document.getElementById('errors').style.display = 'none';
            document.getElementById('error-list').innerHTML = '';

            try {
                const response = await fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (response.ok) {
                    // Success - redirect to login
                    window.location.href = '/admin/login';
                } else {
                    // Show errors
                    if (result.errors) {
                        const errorList = document.getElementById('error-list');
                        for (const field in result.errors) {
                            const errorDiv = document.getElementById(field + '-error');
                            if (errorDiv) {
                                errorDiv.textContent = result.errors[field][0];
                            } else {
                                const li = document.createElement('li');
                                li.textContent = result.errors[field][0];
                                errorList.appendChild(li);
                            }
                        }
                        document.getElementById('errors').style.display = 'block';
                    } else if (result.message) {
                        const errorList = document.getElementById('error-list');
                        const li = document.createElement('li');
                        li.textContent = result.message;
                        errorList.appendChild(li);
                        document.getElementById('errors').style.display = 'block';
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                const errorList = document.getElementById('error-list');
                const li = document.createElement('li');
                li.textContent = '{{ trans('tenant::app.invitation.network-error') }}';
                errorList.appendChild(li);
                document.getElementById('errors').style.display = 'block';
            }
        });
    </script>
</body>
</html>
