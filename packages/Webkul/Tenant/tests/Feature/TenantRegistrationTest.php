<?php

namespace Webkul\Tenant\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Hash;
use Tests\TestCase;
use Webkul\Tenant\Mails\TenantWelcomeMail;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\User\Models\User;

/**
 * Feature tests for tenant registration and provisioning flow.
 */
class TenantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Setup test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Enable registration by default
        Config::set('tenant.provisioning.registration', true);

        // Fake mail to prevent actual email sending
        Mail::fake();

        // Fake events
        Event::fake();
    }

    /**
     * Test that registration form is accessible when enabled.
     */
    public function test_registration_form_accessible_when_enabled()
    {
        // Create an active plan
        SubscriptionPlan::factory()->active()->create();

        $response = $this->get(route('tenant.register'));

        $response->assertStatus(200);
        $response->assertViewIs('tenant::registration.form');
    }

    /**
     * Test that registration form returns 404 when disabled.
     */
    public function test_registration_form_returns_404_when_disabled()
    {
        Config::set('tenant.provisioning.registration', false);

        $response = $this->get(route('tenant.register'));

        $response->assertStatus(404);
    }

    /**
     * Test subdomain availability check returns available.
     */
    public function test_subdomain_availability_check_returns_available()
    {
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'testcompany',
        ]));

        $response->assertStatus(200)
            ->assertJson([
                'message' => trans('tenant::app.registration.subdomain-available'),
                'available' => true,
                'subdomain' => 'testcompany',
            ]);
    }

    /**
     * Test subdomain availability check for taken subdomain.
     */
    public function test_subdomain_availability_check_for_taken_subdomain()
    {
        Tenant::factory()->create(['subdomain' => 'testcompany']);

        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'testcompany',
        ]));

        $response->assertStatus(400)
            ->assertJson([
                'message' => trans('tenant::app.registration.subdomain-taken'),
                'available' => false,
            ]);
    }

    /**
     * Test subdomain availability check for reserved subdomain.
     */
    public function test_subdomain_availability_check_for_reserved_subdomain()
    {
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'www',
        ]));

        $response->assertStatus(400)
            ->assertJson([
                'message' => trans('tenant::app.registration.subdomain-reserved'),
                'available' => false,
            ]);
    }

    /**
     * Test subdomain availability check validation.
     */
    public function test_subdomain_availability_check_validation()
    {
        // Test too short
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'ab',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subdomain']);

        // Test too long
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => str_repeat('a', 64),
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subdomain']);

        // Test invalid characters
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'invalid@domain',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subdomain']);

        // Test uppercase (should be converted to lowercase)
        $response = $this->getJson(route('tenant.register.check-subdomain', [
            'subdomain' => 'TestCompany',
        ]));

        $response->assertStatus(200)
            ->assertJson([
                'subdomain' => 'testcompany', // Should be lowercase
            ]);
    }

    /**
     * Test step validation for step 1 (company details).
     */
    public function test_step_validation_for_company_details()
    {
        $response = $this->postJson(route('tenant.register.validate-step'), [
            'step' => '1',
            'company_name' => '',
            'company_email' => 'invalid-email',
            'company_phone' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['company_name', 'company_email']);
    }

    /**
     * Test step validation for step 2 (subdomain).
     */
    public function test_step_validation_for_subdomain()
    {
        $response = $this->postJson(route('tenant.register.validate-step'), [
            'step' => '2',
            'subdomain' => 'ab',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subdomain']);
    }

    /**
     * Test step validation for step 3 (plan selection).
     */
    public function test_step_validation_for_plan_selection()
    {
        $response = $this->postJson(route('tenant.register.validate-step'), [
            'step' => '3',
            'plan_id' => 999, // Non-existent plan
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['plan_id']);
    }

    /**
     * Test step validation for step 4 (admin user).
     */
    public function test_step_validation_for_admin_user()
    {
        $response = $this->postJson(route('tenant.register.validate-step'), [
            'step' => '4',
            'admin_name' => '',
            'admin_email' => 'invalid-email',
            'admin_password' => 'short',
            'admin_password_confirmation' => 'different',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['admin_name', 'admin_email', 'admin_password']);
    }

    /**
     * Test complete registration flow with valid data.
     */
    public function test_complete_registration_flow_with_valid_data()
    {
        // Create an active plan
        $plan = SubscriptionPlan::factory()->active()->create([
            'trial_days' => 14,
        ]);

        $registrationData = [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'company_phone' => '+1234567890',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ];

        $response = $this->postJson(route('tenant.register'), $registrationData);

        $response->assertStatus(201)
            ->assertJson([
                'message' => trans('tenant::app.registration.success'),
            ]);

        // Assert tenant was created
        $tenant = Tenant::where('subdomain', 'testcompany')->first();
        $this->assertNotNull($tenant);
        $this->assertEquals('Test Company', $tenant->name);
        $this->assertTrue($tenant->is_active);

        // Assert admin user was created
        $admin = User::where('email', 'john@testcompany.com')->first();
        $this->assertNotNull($admin);
        $this->assertEquals('John Doe', $admin->name);
        $this->assertEquals($tenant->id, $admin->tenant_id);
        $this->assertTrue(Hash::check('password123', $admin->password));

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
        $this->assertEquals(0, $usage->contacts_count);
        $this->assertEquals(0, $usage->leads_count);

        // Assert welcome email was queued
        Mail::assertQueued(TenantWelcomeMail::class, function ($mail) use ($tenant, $admin) {
            return $mail->tenant->id === $tenant->id
                && $mail->admin->id === $admin->id;
        });

        // Assert events were dispatched
        Event::assertDispatched('tenant.registration.create.before');
        Event::assertDispatched('tenant.registration.create.after');
    }

    /**
     * Test registration with existing subdomain fails.
     */
    public function test_registration_with_existing_subdomain_fails()
    {
        Tenant::factory()->create(['subdomain' => 'testcompany']);

        $plan = SubscriptionPlan::factory()->active()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => trans('tenant::app.registration.subdomain-taken'),
            ]);

        // Assert no tenant was created
        $this->assertEquals(1, Tenant::where('subdomain', 'testcompany')->count());
    }

    /**
     * Test registration with reserved subdomain fails.
     */
    public function test_registration_with_reserved_subdomain_fails()
    {
        $plan = SubscriptionPlan::factory()->active()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'www', // Reserved subdomain
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => trans('tenant::app.registration.subdomain-reserved'),
            ]);
    }

    /**
     * Test registration with inactive plan fails.
     */
    public function test_registration_with_inactive_plan_fails()
    {
        $plan = SubscriptionPlan::factory()->inactive()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => trans('tenant::app.registration.invalid-plan'),
            ]);
    }

    /**
     * Test registration when disabled returns 403.
     */
    public function test_registration_when_disabled_returns_403()
    {
        Config::set('tenant.provisioning.registration', false);

        $plan = SubscriptionPlan::factory()->active()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => trans('tenant::app.registration.disabled'),
            ]);
    }

    /**
     * Test registration with invalid data fails validation.
     */
    public function test_registration_with_invalid_data_fails_validation()
    {
        $plan = SubscriptionPlan::factory()->active()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => '', // Invalid
            'company_email' => 'invalid-email', // Invalid
            'subdomain' => 'ab', // Too short
            'plan_id' => $plan->id,
            'admin_name' => '', // Invalid
            'admin_email' => 'invalid-email', // Invalid
            'admin_password' => 'short', // Too short
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'company_name',
                'company_email',
                'subdomain',
                'admin_name',
                'admin_email',
                'admin_password',
            ]);
    }

    /**
     * Test get plans endpoint returns active plans.
     */
    public function test_get_plans_endpoint_returns_active_plans()
    {
        SubscriptionPlan::factory()->active()->create([
            'name' => 'Basic Plan',
            'sort_order' => 1,
        ]);

        SubscriptionPlan::factory()->active()->create([
            'name' => 'Premium Plan',
            'sort_order' => 2,
        ]);

        SubscriptionPlan::factory()->inactive()->create([
            'name' => 'Inactive Plan',
        ]);

        $response = $this->getJson(route('tenant.register.plans'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'code',
                        'description',
                        'price',
                        'currency',
                        'billing_interval',
                        'trial_days',
                        'features',
                        'display_price',
                        'interval_label',
                        'trial_label',
                        'limits' => [
                            'users',
                            'contacts',
                            'leads',
                            'storage',
                        ],
                    ],
                ],
            ]);

        // Assert only active plans are returned
        $plans = $response->json('data');
        $this->assertCount(2, $plans);
        $this->assertEquals('Basic Plan', $plans[0]['name']);
        $this->assertEquals('Premium Plan', $plans[1]['name']);
    }

    /**
     * Test domain assignment during registration.
     */
    public function test_domain_assignment_during_registration()
    {
        // Note: Domain assignment is tested via subdomain in the registration flow
        // Custom domain management is handled separately in subtask 4.4

        $plan = SubscriptionPlan::factory()->active()->create();

        $response = $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();
        $this->assertNotNull($tenant);
        $this->assertEquals('testcompany', $tenant->subdomain);
        $this->assertNull($tenant->domain); // Domain should be null initially

        // Test URL generation
        $url = $tenant->getUrl();
        $this->assertStringContainsString('testcompany', $url);
    }

    /**
     * Test welcome email contains correct data.
     */
    public function test_welcome_email_contains_correct_data()
    {
        $plan = SubscriptionPlan::factory()->active()->create([
            'name' => 'Basic Plan',
            'trial_days' => 14,
        ]);

        $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();
        $admin = User::where('email', 'john@testcompany.com')->first();

        Mail::assertQueued(TenantWelcomeMail::class, function ($mail) use ($tenant, $admin, $plan) {
            return $mail->tenant->id === $tenant->id
                && $mail->admin->id === $admin->id
                && $mail->plan->id === $plan->id
                && $mail->hasTo($admin->email)
                && str_contains($mail->subject, $tenant->name);
        });
    }

    /**
     * Test provisioning creates default roles.
     */
    public function test_provisioning_creates_default_roles()
    {
        $plan = SubscriptionPlan::factory()->active()->create();

        $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();

        // Assert default roles were created
        $roles = $tenant->roles;
        $this->assertGreaterThan(0, $roles->count());
        $this->assertContains('Administrator', $roles->pluck('name')->toArray());
        $this->assertContains('Manager', $roles->pluck('name')->toArray());
        $this->assertContains('Sales', $roles->pluck('name')->toArray());
    }

    /**
     * Test registration without trial period.
     */
    public function test_registration_without_trial_period()
    {
        $plan = SubscriptionPlan::factory()->active()->create([
            'trial_days' => null,
        ]);

        $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();
        $subscription = TenantSubscription::where('tenant_id', $tenant->id)->first();

        $this->assertEquals('active', $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
    }

    /**
     * Test subdomain is normalized to lowercase.
     */
    public function test_subdomain_is_normalized_to_lowercase()
    {
        $plan = SubscriptionPlan::factory()->active()->create();

        $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'subdomain' => 'TESTCOMPANY', // Uppercase
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();
        $this->assertNotNull($tenant);
        $this->assertEquals('testcompany', $tenant->subdomain);
    }

    /**
     * Test company settings are stored.
     */
    public function test_company_settings_are_stored()
    {
        $plan = SubscriptionPlan::factory()->active()->create();

        $this->postJson(route('tenant.register'), [
            'company_name' => 'Test Company',
            'company_email' => 'info@testcompany.com',
            'company_phone' => '+1234567890',
            'subdomain' => 'testcompany',
            'plan_id' => $plan->id,
            'admin_name' => 'John Doe',
            'admin_email' => 'john@testcompany.com',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $tenant = Tenant::where('subdomain', 'testcompany')->first();

        // Assert settings are stored
        $settings = app(\Webkul\Tenant\Services\TenantSettings::class);
        $settings->setTenant($tenant);

        $this->assertEquals('Test Company', $settings->get('company.name'));
        $this->assertEquals('info@testcompany.com', $settings->get('company.email'));
        $this->assertEquals('+1234567890', $settings->get('company.phone'));
    }
}
