<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Services\TenantProvisioner;

class TenantRegistrationController
{
    /**
     * Show the registration form.
     */
    public function showRegistrationForm(): View
    {
        // Check if tenant registration is enabled
        if (!config('tenant.provisioning.registration', true)) {
            abort(404);
        }

        // Get active plans for selection
        $plans = SubscriptionPlan::active()
            ->orderBy('sort_order')
            ->get();

        return view('tenant::registration.form', [
            'plans' => $plans,
        ]);
    }

    /**
     * Check subdomain availability.
     */
    public function checkSubdomain(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subdomain' => 'required|string|min:3|max:63|regex:/^[a-z0-9][a-z0-9-]*[a-z0-9]$/',
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.validation-error'),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $subdomain = strtolower($request->subdomain);

        // Check reserved subdomains
        $reserved = config('tenant.provisioning.reserved_subdomains', [
            'www', 'mail', 'ftp', 'localhost', 'admin', 'api', 'app', 'blog',
            'dev', 'staging', 'test', 'demo', 'email', 'smtp', 'pop', 'imap',
            'ns1', 'ns2', 'dns', 'cdn', 'static', 'assets', 'media', 'help',
            'support', 'docs', 'documentation', 'billing', 'payment', 'pay',
            'secure', 'ssl', 'vpn', 'proxy', 'gateway', 'webmail', 'calendar',
        ]);

        if (in_array($subdomain, $reserved)) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.subdomain-reserved'),
                'available' => false,
            ], 400);
        }

        // Check if subdomain already exists
        $existingTenant = Tenant::where('subdomain', $subdomain)->first();

        if ($existingTenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.subdomain-taken'),
                'available' => false,
            ], 400);
        }

        return new JsonResponse([
            'message'   => trans('tenant::app.registration.subdomain-available'),
            'available' => true,
            'subdomain' => $subdomain,
        ], 200);
    }

    /**
     * Validate a specific step of the registration process.
     */
    public function validateStep(Request $request): JsonResponse
    {
        $step = $request->step;

        $rules = match($step) {
            '1' => [
                'company_name' => 'required|string|min:2|max:255',
                'company_email' => 'required|email|max:255',
                'company_phone' => 'nullable|string|max:50',
            ],
            '2' => [
                'subdomain' => 'required|string|min:3|max:63|regex:/^[a-z0-9][a-z0-9-]*[a-z0-9]$/',
            ],
            '3' => [
                'plan_id' => 'required|integer|exists:subscription_plans,id',
            ],
            '4' => [
                'admin_name' => 'required|string|min:2|max:255',
                'admin_email' => 'required|email|max:255',
                'admin_password' => 'required|string|min:8|confirmed',
            ],
            default => []
        };

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.validation-error'),
                'errors'  => $validator->errors(),
            ], 422);
        }

        return new JsonResponse([
            'message' => trans('tenant::app.registration.step-valid'),
        ], 200);
    }

    /**
     * Process the complete registration.
     */
    public function register(Request $request): JsonResponse
    {
        // Check if tenant registration is enabled
        if (!config('tenant.provisioning.registration', true)) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.disabled'),
            ], 403);
        }

        // Validate all steps at once
        $validator = Validator::make($request->all(), [
            // Step 1: Company Details
            'company_name' => 'required|string|min:2|max:255',
            'company_email' => 'required|email|max:255',
            'company_phone' => 'nullable|string|max:50',

            // Step 2: Subdomain
            'subdomain' => 'required|string|min:3|max:63|regex:/^[a-z0-9][a-z0-9-]*[a-z0-9]$/',

            // Step 3: Plan Selection
            'plan_id' => 'required|integer|exists:subscription_plans,id',

            // Step 4: Admin User
            'admin_name' => 'required|string|min:2|max:255',
            'admin_email' => 'required|email|max:255',
            'admin_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.validation-error'),
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Additional subdomain validation
        $subdomain = strtolower($request->subdomain);

        $reserved = config('tenant.provisioning.reserved_subdomains', []);

        if (in_array($subdomain, $reserved)) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.subdomain-reserved'),
            ], 400);
        }

        $existingTenant = Tenant::where('subdomain', $subdomain)->first();

        if ($existingTenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.subdomain-taken'),
            ], 400);
        }

        // Verify plan exists and is active
        $plan = SubscriptionPlan::active()
            ->where('id', $request->plan_id)
            ->first();

        if (!$plan) {
            return new JsonResponse([
                'message' => trans('tenant::app.registration.invalid-plan'),
            ], 400);
        }

        Event::dispatch('tenant.registration.create.before');

        try {
            // Prepare tenant data
            $tenantData = [
                'name'      => $request->company_name,
                'subdomain' => $subdomain,
                'is_active' => true,
                'settings'  => [
                    'company_email' => $request->company_email,
                    'company_phone' => $request->company_phone,
                ],
            ];

            // Prepare admin user data
            $adminData = [
                'name'     => $request->admin_name,
                'email'    => $request->admin_email,
                'password' => $request->admin_password,
            ];

            // Use TenantProvisioner to create the tenant
            $provisioner = app(TenantProvisioner::class);

            $tenant = $provisioner->provision(
                $tenantData,
                $adminData,
                $plan
            );

            Event::dispatch('tenant.registration.create.after', $tenant);

            return new JsonResponse([
                'message' => trans('tenant::app.registration.success'),
                'tenant'  => [
                    'id'        => $tenant->id,
                    'name'      => $tenant->name,
                    'subdomain' => $tenant->subdomain,
                    'url'       => $tenant->getUrl(),
                ],
                'redirect_url' => $tenant->getUrl() . route('login', [], false),
            ], 201);

        } catch (\Exception $e) {
            report($e);

            Event::dispatch('tenant.registration.create.failed');

            return new JsonResponse([
                'message' => trans('tenant::app.registration.failed'),
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get available plans for the registration form.
     */
    public function getPlans(): JsonResponse
    {
        $plans = SubscriptionPlan::active()
            ->orderBy('sort_order')
            ->get()
            ->map(function ($plan) {
                return [
                    'id'               => $plan->id,
                    'name'             => $plan->name,
                    'code'             => $plan->code,
                    'description'      => $plan->description,
                    'price'            => $plan->price,
                    'currency'         => $plan->currency,
                    'billing_interval' => $plan->billing_interval,
                    'trial_days'       => $plan->trial_days,
                    'features'         => $plan->features,
                    'display_price'    => $plan->getDisplayPrice(),
                    'interval_label'   => $plan->getBillingIntervalLabel(),
                    'trial_label'      => $plan->getTrialPeriodLabel(),
                    'limits'           => [
                        'users'    => $plan->max_users,
                        'contacts' => $plan->max_contacts,
                        'leads'    => $plan->max_leads,
                        'storage'  => $plan->max_storage_mb,
                    ],
                ];
            });

        return new JsonResponse([
            'data' => $plans,
        ], 200);
    }
}
