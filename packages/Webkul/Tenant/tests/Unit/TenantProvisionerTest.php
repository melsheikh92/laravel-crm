<?php

namespace Webkul\Tenant\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Webkul\Tenant\Mails\TenantWelcomeMail;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\Tenant\Services\TenantProvisioner;
use Webkul\User\Models\User;
use Webkul\User\Repositories\RoleRepository;
use Webkul\User\Repositories\UserRepository;

class TenantProvisionerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var \Webkul\Tenant\Services\TenantProvisioner
     */
    protected $provisioner;

    /**
     * @var \Webkul\User\Repositories\RoleRepository
     */
    protected $roleRepository;

    /**
     * @var \Webkul\User\Repositories\UserRepository
     */
    protected $userRepository;

    /**
     * Setup test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->provisioner = app(TenantProvisioner::class);
        $this->roleRepository = app(RoleRepository::class);
        $this->userRepository = app(UserRepository::class);

        // Fake events to prevent actual dispatching during tests
        Event::fake();

        // Fake mail to prevent actual email sending during tests
        Mail::fake();
    }

    /**
     * Test that a new tenant can be provisioned successfully.
     */
    public function test_provision_new_tenant()
    {
        // Create a subscription plan
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Basic Plan',
            'code' => 'basic',
            'price' => 29.00,
            'trial_days' => 14,
        ]);

        $tenantData = [
            'name' => 'Test Company',
            'subdomain' => 'testcompany',
            'is_active' => true,
        ];

        $adminData = [
            'name' => 'John Doe',
            'email' => 'john@testcompany.com',
            'password' => 'password123',
        ];

        // Provision the tenant
        $tenant = $this->provisioner->provision($tenantData, $adminData, $plan);

        // Assert tenant was created
        $this->assertInstanceOf(Tenant::class, $tenant);
        $this->assertEquals('Test Company', $tenant->name);
        $this->assertEquals('testcompany', $tenant->subdomain);
        $this->assertTrue($tenant->is_active);

        // Assert admin user was created
        $admin = User::where('email', 'john@testcompany.com')->first();
        $this->assertNotNull($admin);
        $this->assertEquals('John Doe', $admin->name);
        $this->assertEquals($tenant->id, $admin->tenant_id);

        // Assert subscription was created
        $subscription = TenantSubscription::where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($subscription);
        $this->assertEquals($plan->id, $subscription->plan_id);
        $this->assertEquals('trial', $subscription->status);
        $this->assertNotNull($subscription->trial_ends_at);

        // Assert usage tracking was initialized
        $usage = TenantUsage::where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($usage);
        $this->assertEquals(1, $usage->users_count);

        // Assert default roles were created
        $roles = $this->roleRepository->where('tenant_id', $tenant->id)->get();
        $this->assertGreaterThan(0, $roles->count());
        $this->assertContains('Administrator', $roles->pluck('name')->toArray());

        // Assert welcome email was queued
        Mail::assertQueued(TenantWelcomeMail::class, function ($mail) use ($tenant, $admin) {
            return $mail->tenant->id === $tenant->id
                && $mail->admin->id === $admin->id;
        });

        // Assert events were dispatched
        Event::assertDispatched('tenant.provisioning.start');
        Event::assertDispatched('tenant.provisioning.complete');
    }

    /**
     * Test provisioning without trial period.
     */
    public function test_provision_without_trial()
    {
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Premium Plan',
            'code' => 'premium',
            'price' => 99.00,
            'trial_days' => null,
        ]);

        $tenantData = [
            'name' => 'Premium Company',
            'subdomain' => 'premiumco',
        ];

        $adminData = [
            'name' => 'Jane Smith',
            'email' => 'jane@premiumco.com',
            'password' => 'password123',
        ];

        $tenant = $this->provisioner->provision($tenantData, $adminData, $plan);

        $subscription = TenantSubscription::where('tenant_id', $tenant->id)->first();
        $this->assertEquals('active', $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
    }

    /**
     * Test default settings are applied.
     */
    public function test_default_settings_are_applied()
    {
        Config::set('tenant.defaults', [
            'locale' => 'en',
            'timezone' => 'UTC',
            'currency' => 'USD',
            'branding' => [
                'primary_color' => '#4F46E5',
                'secondary_color' => '#10B981',
            ],
        ]);

        $plan = SubscriptionPlan::factory()->create();
        $tenantData = [
            'name' => 'Settings Test',
            'subdomain' => 'settingstest',
            'settings' => [
                'company_email' => 'info@settingstest.com',
                'company_phone' => '+1234567890',
            ],
        ];
        $adminData = [
            'name' => 'Admin User',
            'email' => 'admin@settingstest.com',
            'password' => 'password123',
        ];

        $tenant = $this->provisioner->provision($tenantData, $adminData, $plan);

        // Verify default settings are stored in tenant settings
        $settings = app(\Webkul\Tenant\Services\TenantSettings::class);
        $settings->setTenant($tenant);

        $this->assertEquals('en', $settings->get('locale'));
        $this->assertEquals('UTC', $settings->get('timezone'));
        $this->assertEquals('USD', $settings->get('currency'));
        $this->assertEquals('#4F46E5', $settings->get('branding.primary_color'));
        $this->assertEquals('info@settingstest.com', $settings->get('company.email'));
        $this->assertEquals('+1234567890', $settings->get('company.phone'));
        $this->assertEquals('Settings Test', $settings->get('company.name'));
    }

    /**
     * Test default roles configuration.
     */
    public function test_default_roles_configuration()
    {
        Config::set('tenant.provisioning.default_roles', [
            [
                'name' => 'Administrator',
                'description' => 'Full access to all features',
                'permission_type' => 'all',
            ],
            [
                'name' => 'Manager',
                'description' => 'Can manage leads and contacts',
                'permission_type' => 'custom',
            ],
        ]);

        $plan = SubscriptionPlan::factory()->create();
        $tenant = $this->provisioner->provision(
            ['name' => 'Roles Test', 'subdomain' => 'rolestest'],
            ['name' => 'Admin', 'email' => 'admin@rolestest.com', 'password' => 'password'],
            $plan
        );

        $roles = $this->roleRepository->where('tenant_id', $tenant->id)->get();
        $this->assertEquals(2, $roles->count());
        $this->assertContains('Administrator', $roles->pluck('name')->toArray());
        $this->assertContains('Manager', $roles->pluck('name')->toArray());
    }

    /**
     * Test tenant suspension.
     */
    public function test_suspend_tenant()
    {
        $tenant = Tenant::factory()->create(['is_active' => true]);
        Event::fake();

        $result = $this->provisioner->suspend($tenant);

        $this->assertTrue($result);
        $this->assertFalse($tenant->fresh()->is_active);
        Event::assertDispatched('tenant.provisioning.suspend.before');
        Event::assertDispatched('tenant.provisioning.suspend.after');
    }

    /**
     * Test tenant reactivation.
     */
    public function test_reactivate_tenant()
    {
        $tenant = Tenant::factory()->create(['is_active' => false]);
        Event::fake();

        $result = $this->provisioner->reactivate($tenant);

        $this->assertTrue($result);
        $this->assertTrue($tenant->fresh()->is_active);
        Event::assertDispatched('tenant.provisioning.reactivate.before');
        Event::assertDispatched('tenant.provisioning.reactivate.after');
    }

    /**
     * Test tenant deprovisioning (soft delete).
     */
    public function test_deprovision_tenant()
    {
        $tenant = Tenant::factory()->create();
        Event::fake();

        $result = $this->provisioner->deprovision($tenant);

        $this->assertTrue($result);
        $this->assertSoftDeleted('tenants', ['id' => $tenant->id]);
        Event::assertDispatched('tenant.provisioning.deprovision.start');
        Event::assertDispatched('tenant.provisioning.deprovision.complete');
    }

    /**
     * Test that events are dispatched for each provisioning step.
     */
    public function test_events_dispatched_for_provisioning_steps()
    {
        $plan = SubscriptionPlan::factory()->create();
        $tenantData = ['name' => 'Events Test', 'subdomain' => 'eventstest'];
        $adminData = ['name' => 'Admin', 'email' => 'admin@eventstest.com', 'password' => 'password'];

        $this->provisioner->provision($tenantData, $adminData, $plan);

        $expectedEvents = [
            'tenant.provisioning.start',
            'tenant.provisioning.create_tenant.before',
            'tenant.provisioning.create_tenant.after',
            'tenant.provisioning.create_admin.before',
            'tenant.provisioning.create_admin.after',
            'tenant.provisioning.create_subscription.before',
            'tenant.provisioning.create_subscription.after',
            'tenant.provisioning.initialize_usage.before',
            'tenant.provisioning.initialize_usage.after',
            'tenant.provisioning.create_roles.before',
            'tenant.provisioning.create_roles.after',
            'tenant.provisioning.apply_settings.before',
            'tenant.provisioning.apply_settings.after',
            'tenant.provisioning.send_welcome_email.before',
            'tenant.provisioning.send_welcome_email.after',
            'tenant.provisioning.complete',
        ];

        foreach ($expectedEvents as $event) {
            Event::assertDispatched($event);
        }
    }

    /**
     * Test that provisioning configuration is correct.
     */
    public function test_provisioning_configuration()
    {
        // Test default roles configuration
        $defaultRoles = Config::get('tenant.provisioning.default_roles', []);
        $this->assertIsArray($defaultRoles);
        $this->assertGreaterThan(0, count($defaultRoles));

        // Test reserved subdomains
        $reservedSubdomains = Config::get('tenant.provisioning.reserved_subdomains', []);
        $this->assertIsArray($reservedSubdomains);
        $this->assertContains('www', $reservedSubdomains);
        $this->assertContains('admin', $reservedSubdomains);
        $this->assertContains('mail', $reservedSubdomains);

        // Test provisioning settings
        $this->assertIsBool(Config::get('tenant.provisioning.registration'));
        $this->assertIsBool(Config::get('tenant.provisioning.create_defaults'));
    }
}
