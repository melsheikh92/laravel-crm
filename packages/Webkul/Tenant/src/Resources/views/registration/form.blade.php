@extends('admin::layouts.anonymous')

@section('page_title')
    {{ trans('tenant::app.registration.title') }}
@stop

@push('styles')
    <style>
        .registration-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .registration-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .registration-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .registration-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .registration-header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .registration-body {
            padding: 40px;
        }

        .stepper {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .stepper::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e5e7eb;
            z-index: 0;
        }

        .step {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: 600;
            font-size: 16px;
        }

        .step.active .step-number {
            background: #667eea;
            color: white;
        }

        .step.completed .step-number {
            background: #10b981;
            color: white;
        }

        .step-label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }

        .step.active .step-label,
        .step.completed .step-label {
            color: #374151;
            font-weight: 600;
        }

        .step-content {
            display: none;
        }

        .step-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-text {
            font-size: 12px;
            color: #6b7280;
            margin-top: 6px;
        }

        .subdomain-wrapper {
            display: flex;
            align-items: center;
        }

        .subdomain-input {
            flex: 1;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .subdomain-suffix {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-left: 0;
            padding: 10px 14px;
            border-top-right-radius: 6px;
            border-bottom-right-radius: 6px;
            color: #6b7280;
            font-size: 14px;
            white-space: nowrap;
        }

        .availability-status {
            margin-top: 10px;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 14px;
            display: none;
        }

        .availability-status.available {
            background: #d1fae5;
            color: #065f46;
            display: block;
        }

        .availability-status.unavailable {
            background: #fee2e2;
            color: #991b1b;
            display: block;
        }

        .plan-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .plan-card {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 24px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }

        .plan-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .plan-card.selected {
            border-color: #667eea;
            background: #f5f3ff;
        }

        .plan-card.most-popular::before {
            content: 'Most Popular';
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .plan-name {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #111827;
        }

        .plan-price {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 16px;
        }

        .plan-price span {
            font-size: 14px;
            color: #6b7280;
            font-weight: 400;
        }

        .plan-features {
            list-style: none;
            padding: 0;
            margin: 16px 0;
        }

        .plan-features li {
            padding: 6px 0;
            font-size: 14px;
            color: #4b5563;
        }

        .plan-features li:before {
            content: '✓';
            color: #10b981;
            font-weight: bold;
            margin-right: 8px;
        }

        .trial-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 12px;
        }

        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a67d8;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .review-section {
            margin-bottom: 24px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 6px;
        }

        .review-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
            font-size: 16px;
        }

        .review-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }

        .review-label {
            color: #6b7280;
        }

        .review-value {
            color: #111827;
            font-weight: 500;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .registration-container {
                padding: 0 10px;
                margin: 20px auto;
            }

            .registration-header,
            .registration-body {
                padding: 20px;
            }

            .stepper {
                flex-wrap: wrap;
                margin-bottom: 24px;
            }

            .step {
                flex: 0 0 50%;
                margin-bottom: 10px;
            }

            .plan-cards {
                grid-template-columns: 1fr;
            }

            .button-group {
                flex-direction: column-reverse;
                gap: 10px;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    <div class="registration-container">
        <div class="registration-card">
            <div class="registration-header">
                <h1>{{ trans('tenant::app.registration.title') }}</h1>
                <p>{{ trans('tenant::app.registration.description') }}</p>
            </div>

            <div class="registration-body">
                <div id="error-container"></div>

                <div class="stepper">
                    @foreach(range(1, 5) as $step)
                        <div class="step" data-step="{{ $step }}">
                            <div class="step-number">{{ $step }}</div>
                            <div class="step-label">{{ trans('tenant::app.registration.steps.' . $step) }}</div>
                        </div>
                    @endforeach
                </div>

                <form id="registration-form">
                    <!-- Step 1: Company Details -->
                    <div class="step-content active" data-step="1">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">
                            {{ trans('tenant::app.registration.step-1.title') }}
                        </h2>
                        <p style="color: #6b7280; margin-bottom: 24px;">
                            {{ trans('tenant::app.registration.step-1.description') }}
                        </p>

                        <div class="form-group">
                            <label class="form-label" for="company_name">
                                {{ trans('tenant::app.registration.step-1.company-name') }} *
                            </label>
                            <input type="text"
                                   id="company_name"
                                   name="company_name"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-1.company-name-placeholder') }}"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="company_email">
                                {{ trans('tenant::app.registration.step-1.company-email') }} *
                            </label>
                            <input type="email"
                                   id="company_email"
                                   name="company_email"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-1.company-email-placeholder') }}"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="company_phone">
                                {{ trans('tenant::app.registration.step-1.company-phone') }}
                            </label>
                            <input type="tel"
                                   id="company_phone"
                                   name="company_phone"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-1.company-phone-placeholder') }}">
                            <div class="form-text">{{ trans('tenant::app.registration.step-1.company-phone') }}</div>
                        </div>
                    </div>

                    <!-- Step 2: Subdomain -->
                    <div class="step-content" data-step="2">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">
                            {{ trans('tenant::app.registration.step-2.title') }}
                        </h2>
                        <p style="color: #6b7280; margin-bottom: 24px;">
                            {{ trans('tenant::app.registration.step-2.description') }}
                        </p>

                        <div class="form-group">
                            <label class="form-label" for="subdomain">
                                {{ trans('tenant::app.registration.step-2.subdomain') }} *
                            </label>
                            <div class="subdomain-wrapper">
                                <input type="text"
                                       id="subdomain"
                                       name="subdomain"
                                       class="form-control subdomain-input"
                                       placeholder="{{ trans('tenant::app.registration.step-2.subdomain-placeholder') }}"
                                       required
                                       pattern="^[a-z0-9][a-z0-9-]*[a-z0-9]$"
                                       minlength="3"
                                       maxlength="63">
                                <span class="subdomain-suffix">.{{ parse_url(config('app.url'), PHP_URL_HOST) }}</span>
                            </div>
                            <div class="form-text">{{ trans('tenant::app.registration.step-2.subdomain-help') }}</div>
                        </div>

                        <button type="button"
                                class="btn btn-secondary"
                                id="check-availability-btn">
                            {{ trans('tenant::app.registration.step-2.check-availability') }}
                        </button>

                        <div id="availability-status" class="availability-status"></div>
                    </div>

                    <!-- Step 3: Plan Selection -->
                    <div class="step-content" data-step="3">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">
                            {{ trans('tenant::app.registration.step-3.title') }}
                        </h2>
                        <p style="color: #6b7280; margin-bottom: 24px;">
                            {{ trans('tenant::app.registration.step-3.description') }}
                        </p>

                        <div id="plans-container" class="plan-cards">
                            <!-- Plans will be loaded here -->
                        </div>

                        <input type="hidden" id="plan_id" name="plan_id" required>
                    </div>

                    <!-- Step 4: Admin User -->
                    <div class="step-content" data-step="4">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">
                            {{ trans('tenant::app.registration.step-4.title') }}
                        </h2>
                        <p style="color: #6b7280; margin-bottom: 24px;">
                            {{ trans('tenant::app.registration.step-4.description') }}
                        </p>

                        <div class="form-group">
                            <label class="form-label" for="admin_name">
                                {{ trans('tenant::app.registration.step-4.admin-name') }} *
                            </label>
                            <input type="text"
                                   id="admin_name"
                                   name="admin_name"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-4.admin-name-placeholder') }}"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_email">
                                {{ trans('tenant::app.registration.step-4.admin-email') }} *
                            </label>
                            <input type="email"
                                   id="admin_email"
                                   name="admin_email"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-4.admin-email-placeholder') }}"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_password">
                                {{ trans('tenant::app.registration.step-4.admin-password') }} *
                            </label>
                            <input type="password"
                                   id="admin_password"
                                   name="admin_password"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-4.admin-password-placeholder') }}"
                                   required
                                   minlength="8">
                            <div class="form-text">{{ trans('tenant::app.registration.step-4.password-help') }}</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_password_confirmation">
                                {{ trans('tenant::app.registration.step-4.admin-password-confirm') }} *
                            </label>
                            <input type="password"
                                   id="admin_password_confirmation"
                                   name="admin_password_confirmation"
                                   class="form-control"
                                   placeholder="{{ trans('tenant::app.registration.step-4.admin-password-confirm') }}"
                                   required>
                        </div>
                    </div>

                    <!-- Step 5: Review -->
                    <div class="step-content" data-step="5">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">
                            {{ trans('tenant::app.registration.step-5.title') }}
                        </h2>
                        <p style="color: #6b7280; margin-bottom: 24px;">
                            {{ trans('tenant::app.registration.step-5.description') }}
                        </p>

                        <div class="review-section">
                            <div class="review-title">{{ trans('tenant::app.registration.step-5.company-info') }}</div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-1.company-name') }}:</span>
                                <span class="review-value" id="review-company-name"></span>
                            </div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-1.company-email') }}:</span>
                                <span class="review-value" id="review-company-email"></span>
                            </div>
                        </div>

                        <div class="review-section">
                            <div class="review-title">{{ trans('tenant::app.registration.step-5.subdomain-info') }}</div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-2.subdomain') }}:</span>
                                <span class="review-value" id="review-subdomain"></span>
                            </div>
                        </div>

                        <div class="review-section">
                            <div class="review-title">{{ trans('tenant::app.registration.step-5.plan-info') }}</div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-3.select-plan') }}:</span>
                                <span class="review-value" id="review-plan"></span>
                            </div>
                        </div>

                        <div class="review-section">
                            <div class="review-title">{{ trans('tenant::app.registration.step-5.admin-info') }}</div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-4.admin-name') }}:</span>
                                <span class="review-value" id="review-admin-name"></span>
                            </div>
                            <div class="review-item">
                                <span class="review-label">{{ trans('tenant::app.registration.step-4.admin-email') }}:</span>
                                <span class="review-value" id="review-admin-email"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="button-group">
                        <button type="button" class="btn btn-secondary" id="prev-btn" style="display: none;">
                            {{ trans('tenant::app.registration.previous') }}
                        </button>
                        <button type="button" class="btn btn-primary" id="next-btn">
                            {{ trans('tenant::app.registration.next') }}
                        </button>
                        <button type="submit" class="btn btn-primary" id="submit-btn" style="display: none;">
                            {{ trans('tenant::app.registration.submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 5;
        let plans = [];

        // DOM Elements
        const form = document.getElementById('registration-form');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const submitBtn = document.getElementById('submit-btn');
        const errorContainer = document.getElementById('error-container');

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadPlans();
            setupEventListeners();
        });

        function loadPlans() {
            fetch('{{ route('tenant.registration.plans') }}')
                .then(response => response.json())
                .then(data => {
                    plans = data.data;
                    renderPlans();
                })
                .catch(error => {
                    showError('Failed to load plans. Please refresh the page.');
                });
        }

        function renderPlans() {
            const container = document.getElementById('plans-container');
            container.innerHTML = plans.map((plan, index) => `
                <div class="plan-card ${index === 1 ? 'most-popular' : ''}" data-plan-id="${plan.id}">
                    ${plan.trial_label ? `<div class="trial-badge">${plan.trial_label} Trial</div>` : ''}
                    <div class="plan-name">${plan.name}</div>
                    <div class="plan-price">
                        ${plan.display_price}
                        <span>{{ trans('tenant::app.registration.step-3.' + plan.billing_interval) }}</span>
                    </div>
                    <ul class="plan-features">
                        ${plan.features.map(feature => `<li>${feature}</li>`).join('')}
                    </ul>
                </div>
            `).join('');

            // Add click handlers
            container.querySelectorAll('.plan-card').forEach(card => {
                card.addEventListener('click', function() {
                    container.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    document.getElementById('plan_id').value = this.dataset.planId;
                });
            });
        }

        function setupEventListeners() {
            prevBtn.addEventListener('click', previousStep);
            nextBtn.addEventListener('click', nextStep);
            form.addEventListener('submit', submitForm);

            // Subdomain availability check
            const checkBtn = document.getElementById('check-availability-btn');
            const subdomainInput = document.getElementById('subdomain');

            checkBtn.addEventListener('click', checkSubdomainAvailability);
            subdomainInput.addEventListener('input', function() {
                document.getElementById('availability-status').style.display = 'none';
            });
        }

        function checkSubdomainAvailability() {
            const subdomain = document.getElementById('subdomain').value.trim().toLowerCase();
            const statusDiv = document.getElementById('availability-status');
            const checkBtn = document.getElementById('check-availability-btn');

            if (!subdomain) {
                return;
            }

            // Validate format
            const pattern = /^[a-z0-9][a-z0-9-]*[a-z0-9]$/;
            if (!pattern.test(subdomain) || subdomain.length < 3 || subdomain.length > 63) {
                statusDiv.className = 'availability-status unavailable';
                statusDiv.textContent = '{{ trans('tenant::app.registration.step-2.invalid-format') }}';
                statusDiv.style.display = 'block';
                return;
            }

            checkBtn.disabled = true;
            checkBtn.innerHTML = '<span class="loading"></span> {{ trans('tenant::app.registration.step-2.checking') }}';

            fetch('{{ route('tenant.registration.check-subdomain') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ subdomain: subdomain })
            })
            .then(response => response.json())
            .then(data => {
                if (data.available) {
                    statusDiv.className = 'availability-status available';
                    statusDiv.textContent = data.message;
                } else {
                    statusDiv.className = 'availability-status unavailable';
                    statusDiv.textContent = data.message;
                }
                statusDiv.style.display = 'block';
            })
            .catch(error => {
                statusDiv.className = 'availability-status unavailable';
                statusDiv.textContent = 'Error checking availability. Please try again.';
                statusDiv.style.display = 'block';
            })
            .finally(() => {
                checkBtn.disabled = false;
                checkBtn.innerHTML = '{{ trans('tenant::app.registration.step-2.check-availability') }}';
            });
        }

        function validateStep(step) {
            const formData = new FormData();
            const stepData = getStepData(step);

            Object.keys(stepData).forEach(key => {
                formData.append(key, stepData[key]);
            });
            formData.append('step', step);

            return fetch('{{ route('tenant.registration.validate-step') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    clearError();
                    return true;
                } else {
                    showError(data.errors || { message: 'Validation failed' });
                    return false;
                }
            })
            .catch(error => {
                showError('Validation error. Please try again.');
                return false;
            });
        }

        function getStepData(step) {
            const data = {};
            switch(step) {
                case 1:
                    data.company_name = document.getElementById('company_name').value;
                    data.company_email = document.getElementById('company_email').value;
                    data.company_phone = document.getElementById('company_phone').value;
                    break;
                case 2:
                    data.subdomain = document.getElementById('subdomain').value;
                    break;
                case 3:
                    data.plan_id = document.getElementById('plan_id').value;
                    break;
                case 4:
                    data.admin_name = document.getElementById('admin_name').value;
                    data.admin_email = document.getElementById('admin_email').value;
                    data.admin_password = document.getElementById('admin_password').value;
                    data.admin_password_confirmation = document.getElementById('admin_password_confirmation').value;
                    break;
            }
            return data;
        }

        async function nextStep() {
            const valid = await validateStep(currentStep);
            if (!valid) return;

            if (currentStep < totalSteps) {
                currentStep++;
                updateUI();
            }
        }

        function previousStep() {
            if (currentStep > 1) {
                currentStep--;
                updateUI();
            }
        }

        function updateUI() {
            // Update step indicators
            document.querySelectorAll('.step').forEach((step, index) => {
                const stepNum = index + 1;
                step.classList.remove('active', 'completed');
                if (stepNum === currentStep) {
                    step.classList.add('active');
                } else if (stepNum < currentStep) {
                    step.classList.add('completed');
                }
            });

            // Show/hide step content
            document.querySelectorAll('.step-content').forEach(content => {
                content.classList.remove('active');
                if (parseInt(content.dataset.step) === currentStep) {
                    content.classList.add('active');
                }
            });

            // Update buttons
            prevBtn.style.display = currentStep > 1 ? 'inline-block' : 'none';
            nextBtn.style.display = currentStep < totalSteps ? 'inline-block' : 'none';
            submitBtn.style.display = currentStep === totalSteps ? 'inline-block' : 'none';

            // Update review step
            if (currentStep === 5) {
                updateReview();
            }
        }

        function updateReview() {
            document.getElementById('review-company-name').textContent = document.getElementById('company_name').value;
            document.getElementById('review-company-email').textContent = document.getElementById('company_email').value;
            document.getElementById('review-subdomain').textContent = document.getElementById('subdomain').value + '.{{ parse_url(config('app.url'), PHP_URL_HOST) }}';

            const planId = document.getElementById('plan_id').value;
            const plan = plans.find(p => p.id == planId);
            document.getElementById('review-plan').textContent = plan ? plan.name : '';

            document.getElementById('review-admin-name').textContent = document.getElementById('admin_name').value;
            document.getElementById('review-admin-email').textContent = document.getElementById('admin_email').value;
        }

        function submitForm(e) {
            e.preventDefault();

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading"></span> {{ trans('tenant::app.registration.processing') }}';

            const formData = new FormData(form);

            fetch('{{ route('tenant.registration.register') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    // Success - redirect to login
                    window.location.href = data.redirect_url;
                } else {
                    showError(data.errors || { message: data.message || 'Registration failed' });
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '{{ trans('tenant::app.registration.submit') }}';
                }
            })
            .catch(error => {
                showError('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '{{ trans('tenant::app.registration.submit') }}';
            });
        }

        function showError(errors) {
            clearError();
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';

            if (typeof errors === 'string') {
                errorDiv.textContent = errors;
            } else if (errors.message) {
                errorDiv.textContent = errors.message;
            } else {
                Object.values(errors).forEach(messages => {
                    const msg = document.createElement('div');
                    msg.textContent = Array.isArray(messages) ? messages.join(', ') : messages;
                    errorDiv.appendChild(msg);
                });
            }

            errorContainer.appendChild(errorDiv);
            errorContainer.scrollIntoView({ behavior: 'smooth', block: 'top' });
        }

        function clearError() {
            errorContainer.innerHTML = '';
        }
    </script>
@endsection
