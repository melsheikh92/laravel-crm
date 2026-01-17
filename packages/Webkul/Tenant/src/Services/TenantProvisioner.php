<?php

namespace Webkul\Tenant\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Webkul\Tenant\Mails\TenantDeprovisioningMail;
use Webkul\Tenant\Mails\TenantReactivationMail;
use Webkul\Tenant\Mails\TenantSuspensionMail;
use Webkul\Tenant\Mails\TenantWelcomeMail;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\User\Models\User;
use Webkul\User\Repositories\RoleRepository;
use Webkul\User\Repositories\UserRepository;

class TenantProvisioner
{
    /**
     * Create a new tenant provisioner instance.
     */
    public function __construct(
        protected UserRepository $userRepository,
        protected RoleRepository $roleRepository,
        protected TenantSettings $tenantSettings,
        protected UsageTracker $usageTracker
    ) {}

    /**
     * Provision a new tenant with all required setup.
     *
     * @param  array  $tenantData
     * @param  array  $adminData
     * @param  SubscriptionPlan  $plan
     * @return Tenant
     */
    public function provision(array $tenantData, array $adminData, SubscriptionPlan $plan): Tenant
    {
        Event::dispatch('tenant.provisioning.start', $tenantData);

        // Step 1: Create tenant record
        $tenant = $this->createTenant($tenantData);

        // Step 2: Create admin user
        $admin = $this->createAdminUser($tenant, $adminData);

        // Step 3: Create subscription
        $subscription = $this->createSubscription($tenant, $plan);

        // Step 4: Initialize usage tracking
        $this->initializeUsageTracking($tenant);

        // Step 5: Create default roles and permissions
        $this->createDefaultRoles($tenant);

        // Step 6: Apply default settings
        $this->applyDefaultSettings($tenant, $tenantData);

        // Step 7: Send welcome email
        $this->sendWelcomeEmail($tenant, $admin, $plan);

        Event::dispatch('tenant.provisioning.complete', $tenant);

        return $tenant;
    }

    /**
     * Create the tenant record.
     */
    protected function createTenant(array $data): Tenant
    {
        Event::dispatch('tenant.provisioning.create_tenant.before');

        $tenant = Tenant::create([
            'name'      => $data['name'],
            'subdomain' => $data['subdomain'],
            'domain'    => $data['domain'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'settings'  => $data['settings'] ?? [],
        ]);

        Event::dispatch('tenant.provisioning.create_tenant.after', $tenant);

        return $tenant;
    }

    /**
     * Create the admin user for the tenant.
     */
    protected function createAdminUser(Tenant $tenant, array $data): User
    {
        Event::dispatch('tenant.provisioning.create_admin.before', $tenant);

        // Find or create the Administrator role
        $adminRole = $this->roleRepository
            ->where('tenant_id', $tenant->id)
            ->where('name', 'Administrator')
            ->first();

        if (!$adminRole) {
            $adminRole = $this->roleRepository->create([
                'name'            => 'Administrator',
                'description'     => 'Full access to all features',
                'permission_type' => 'all',
                'tenant_id'       => $tenant->id,
            ]);
        }

        // Create admin user
        $admin = $this->userRepository->create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role_id'   => $adminRole->id,
            'tenant_id' => $tenant->id,
            'status'    => 1,
        ]);

        Event::dispatch('tenant.provisioning.create_admin.after', $admin);

        return $admin;
    }

    /**
     * Create the subscription for the tenant.
     */
    protected function createSubscription(Tenant $tenant, SubscriptionPlan $plan): TenantSubscription
    {
        Event::dispatch('tenant.provisioning.create_subscription.before', $tenant);

        $trialEndDate = null;
        $subscriptionStatus = 'active';

        if ($plan->trial_days) {
            $trialEndDate = Carbon::now()->addDays($plan->trial_days);
            $subscriptionStatus = 'trial';
        }

        $subscription = TenantSubscription::create([
            'tenant_id'     => $tenant->id,
            'plan_id'       => $plan->id,
            'starts_at'     => Carbon::now(),
            'trial_ends_at' => $trialEndDate,
            'status'        => $subscriptionStatus,
        ]);

        Event::dispatch('tenant.provisioning.create_subscription.after', $subscription);

        return $subscription;
    }

    /**
     * Initialize usage tracking for the tenant.
     */
    protected function initializeUsageTracking(Tenant $tenant): void
    {
        Event::dispatch('tenant.provisioning.initialize_usage.before', $tenant);

        TenantUsage::create([
            'tenant_id'           => $tenant->id,
            'users_count'         => 1, // Admin user already created
            'contacts_count'      => 0,
            'leads_count'         => 0,
            'activities_count'    => 0,
            'storage_used_mb'     => 0,
            'last_calculated_at'  => Carbon::now(),
        ]);

        Event::dispatch('tenant.provisioning.initialize_usage.after', $tenant);
    }

    /**
     * Create default roles for the tenant.
     */
    protected function createDefaultRoles(Tenant $tenant): void
    {
        Event::dispatch('tenant.provisioning.create_roles.before', $tenant);

        $defaultRoles = config('tenant.provisioning.default_roles', [
            [
                'name'            => 'Administrator',
                'description'     => 'Full access to all features',
                'permission_type' => 'all',
            ],
            [
                'name'            => 'Manager',
                'description'     => 'Can manage leads, contacts, and activities',
                'permission_type' => 'custom',
            ],
            [
                'name'            => 'Sales',
                'description'     => 'Can view and manage own leads and contacts',
                'permission_type' => 'custom',
            ],
        ]);

        foreach ($defaultRoles as $roleData) {
            $this->roleRepository->create([
                'name'            => $roleData['name'],
                'description'     => $roleData['description'],
                'permission_type' => $roleData['permission_type'],
                'tenant_id'       => $tenant->id,
            ]);
        }

        Event::dispatch('tenant.provisioning.create_roles.after', $tenant);
    }

    /**
     * Apply default settings to the tenant.
     */
    protected function applyDefaultSettings(Tenant $tenant, array $registrationData): void
    {
        Event::dispatch('tenant.provisioning.apply_settings.before', $tenant);

        // Set tenant context for settings service
        $this->tenantSettings->setTenant($tenant);

        // Apply default settings from config
        $defaults = config('tenant.defaults', []);

        foreach ($defaults as $key => $value) {
            $this->tenantSettings->set($key, $value);
        }

        // Apply company-specific settings
        if (isset($registrationData['settings']['company_email'])) {
            $this->tenantSettings->set('company.email', $registrationData['settings']['company_email']);
        }

        if (isset($registrationData['settings']['company_phone'])) {
            $this->tenantSettings->set('company.phone', $registrationData['settings']['company_phone']);
        }

        // Set company name from tenant name
        $this->tenantSettings->set('company.name', $tenant->name);

        Event::dispatch('tenant.provisioning.apply_settings.after', $tenant);
    }

    /**
     * Send welcome email to the admin user.
     */
    protected function sendWelcomeEmail(Tenant $tenant, User $admin, SubscriptionPlan $plan): void
    {
        try {
            Event::dispatch('tenant.provisioning.send_welcome_email.before', $tenant);

            Mail::queue(new TenantWelcomeMail($tenant, $admin, $plan));

            Event::dispatch('tenant.provisioning.send_welcome_email.after', $tenant);
        } catch (\Exception $e) {
            // Log error but don't fail the provisioning
            report($e);
        }
    }

    /**
     * Deprovision a tenant (soft delete with cleanup).
     *
     * @param  Tenant  $tenant
     * @param  string  $reason
     * @return bool
     */
    public function deprovision(Tenant $tenant, string $reason = 'Account deleted due to policy violation or administrative action.'): bool
    {
        Event::dispatch('tenant.provisioning.deprovision.start', $tenant);

        // Send deprovisioning notification before deleting if enabled
        if (config('tenant.retention.notifications.deletion', true)) {
            $this->sendDeprovisioningNotification($tenant, $reason);
        }

        // Soft delete the tenant
        $tenant->delete();

        Event::dispatch('tenant.provisioning.deprovision.complete', $tenant);

        return true;
    }

    /**
     * Send deprovisioning notification to tenant admin users.
     *
     * @param  Tenant  $tenant
     * @param  string  $reason
     * @return void
     */
    protected function sendDeprovisioningNotification(Tenant $tenant, string $reason): void
    {
        try {
            $adminUsers = User::where('tenant_id', $tenant->id)
                ->where('status', 1)
                ->whereHas('role', function ($query) {
                    $query->where('permission_type', 'all');
                })
                ->get();

            foreach ($adminUsers as $admin) {
                Mail::to($admin->email)->queue(new TenantDeprovisioningMail($tenant, $reason));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the deprovisioning
            report($e);
        }
    }

    /**
     * Reactivate a suspended tenant.
     *
     * @param  Tenant  $tenant
     * @return bool
     */
    public function reactivate(Tenant $tenant): bool
    {
        Event::dispatch('tenant.provisioning.reactivate.before', $tenant);

        $tenant->is_active = true;
        $tenant->save();

        Event::dispatch('tenant.provisioning.reactivate.after', $tenant);

        // Send reactivation notification if enabled
        if (config('tenant.retention.notifications.reactivation', true)) {
            $this->sendReactivationNotification($tenant);
        }

        return true;
    }

    /**
     * Send reactivation notification to tenant admin users.
     *
     * @param  Tenant  $tenant
     * @return void
     */
    protected function sendReactivationNotification(Tenant $tenant): void
    {
        try {
            $adminUsers = User::where('tenant_id', $tenant->id)
                ->where('status', 1)
                ->whereHas('role', function ($query) {
                    $query->where('permission_type', 'all');
                })
                ->get();

            foreach ($adminUsers as $admin) {
                Mail::to($admin->email)->queue(new TenantReactivationMail($tenant));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the reactivation
            report($e);
        }
    }

    /**
     * Suspend a tenant.
     *
     * @param  Tenant  $tenant
     * @param  string  $reason
     * @return bool
     */
    public function suspend(Tenant $tenant, string $reason = 'Account suspended due to policy violation or administrative action.'): bool
    {
        Event::dispatch('tenant.provisioning.suspend.before', $tenant);

        $tenant->is_active = false;
        $tenant->save();

        Event::dispatch('tenant.provisioning.suspend.after', $tenant);

        // Send suspension notification if enabled
        if (config('tenant.retention.notifications.suspension', true)) {
            $this->sendSuspensionNotification($tenant, $reason);
        }

        return true;
    }

    /**
     * Send suspension notification to tenant admin users.
     *
     * @param  Tenant  $tenant
     * @param  string  $reason
     * @return void
     */
    protected function sendSuspensionNotification(Tenant $tenant, string $reason): void
    {
        try {
            $adminUsers = User::where('tenant_id', $tenant->id)
                ->where('status', 1)
                ->whereHas('role', function ($query) {
                    $query->where('permission_type', 'all');
                })
                ->get();

            foreach ($adminUsers as $admin) {
                Mail::to($admin->email)->queue(new TenantSuspensionMail($tenant, $reason));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the suspension
            report($e);
        }
    }
}
