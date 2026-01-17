<?php

namespace Webkul\Tenant\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\Tenant\Models\Invoice;

class TenantTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a tenant can be created.
     */
    public function test_tenant_can_be_created()
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Test Company',
            'subdomain' => 'testcompany',
        ]);

        $this->assertDatabaseHas('tenants', [
            'name' => 'Test Company',
            'subdomain' => 'testcompany',
        ]);

        $this->assertTrue($tenant->is_active);
    }

    /**
     * Test tenant-active scope.
     */
    public function test_active_scope_filters_active_tenants()
    {
        Tenant::factory()->create(['is_active' => true]);
        Tenant::factory()->create(['is_active' => false]);
        Tenant::factory()->create(['is_active' => true]);

        $activeTenants = Tenant::active()->get();

        $this->assertCount(2, $activeTenants);
        $activeTenants->each(function ($tenant) {
            $this->assertTrue($tenant->is_active);
        });
    }

    /**
     * Test tenant-inactive scope.
     */
    public function test_inactive_scope_filters_inactive_tenants()
    {
        Tenant::factory()->create(['is_active' => true]);
        Tenant::factory()->create(['is_active' => false]);
        Tenant::factory()->create(['is_active' => false]);

        $inactiveTenants = Tenant::inactive()->get();

        $this->assertCount(2, $inactiveTenants);
        $inactiveTenants->each(function ($tenant) {
            $this->assertFalse($tenant->is_active);
        });
    }

    /**
     * Test find by domain method.
     */
    public function test_find_by_domain()
    {
        $tenant = Tenant::factory()->create([
            'domain' => 'example.com',
            'is_active' => true,
        ]);

        $found = Tenant::findByDomain('example.com');

        $this->assertNotNull($found);
        $this->assertEquals($tenant->id, $found->id);
        $this->assertEquals('example.com', $found->domain);
    }

    /**
     * Test find by domain returns null for inactive tenant.
     */
    public function test_find_by_domain_returns_null_for_inactive_tenant()
    {
        Tenant::factory()->create([
            'domain' => 'example.com',
            'is_active' => false,
        ]);

        $found = Tenant::findByDomain('example.com');

        $this->assertNull($found);
    }

    /**
     * Test find by subdomain method.
     */
    public function test_find_by_subdomain()
    {
        $tenant = Tenant::factory()->create([
            'subdomain' => 'mycompany',
            'is_active' => true,
        ]);

        $found = Tenant::findBySubdomain('mycompany');

        $this->assertNotNull($found);
        $this->assertEquals($tenant->id, $found->id);
        $this->assertEquals('mycompany', $found->subdomain);
    }

    /**
     * Test find by subdomain returns null for inactive tenant.
     */
    public function test_find_by_subdomain_returns_null_for_inactive_tenant()
    {
        Tenant::factory()->create([
            'subdomain' => 'mycompany',
            'is_active' => false,
        ]);

        $found = Tenant::findBySubdomain('mycompany');

        $this->assertNull($found);
    }

    /**
     * Test match domain method with exact domain match.
     */
    public function test_match_domain_with_exact_domain()
    {
        $tenant = Tenant::factory()->create([
            'domain' => 'example.com',
            'is_active' => true,
        ]);

        $found = Tenant::matchDomain('example.com');

        $this->assertNotNull($found);
        $this->assertEquals($tenant->id, $found->id);
    }

    /**
     * Test match domain method with subdomain.
     */
    public function test_match_domain_with_subdomain()
    {
        $tenant = Tenant::factory()->create([
            'subdomain' => 'mycompany',
            'is_active' => true,
        ]);

        $found = Tenant::matchDomain('mycompany.example.com');

        $this->assertNotNull($found);
        $this->assertEquals($tenant->id, $found->id);
    }

    /**
     * Test match domain returns null when no match found.
     */
    public function test_match_domain_returns_null_when_no_match()
    {
        Tenant::factory()->create(['domain' => 'example.com']);
        Tenant::factory()->create(['subdomain' => 'mycompany']);

        $found = Tenant::matchDomain('nonexistent.example.com');

        $this->assertNull($found);
    }

    /**
     * Test isActive method.
     */
    public function test_is_active_method()
    {
        $activeTenant = Tenant::factory()->create(['is_active' => true]);
        $inactiveTenant = Tenant::factory()->create(['is_active' => false]);

        $this->assertTrue($activeTenant->isActive());
        $this->assertFalse($inactiveTenant->isActive());
    }

    /**
     * Test activate method.
     */
    public function test_activate_method()
    {
        $tenant = Tenant::factory()->create(['is_active' => false]);

        $result = $tenant->activate();

        $this->assertTrue($result);
        $this->assertTrue($tenant->fresh()->is_active);
    }

    /**
     * Test deactivate method.
     */
    public function test_deactivate_method()
    {
        $tenant = Tenant::factory()->create(['is_active' => true]);

        $result = $tenant->deactivate();

        $this->assertTrue($result);
        $this->assertFalse($tenant->fresh()->is_active);
    }

    /**
     * Test getSetting method.
     */
    public function test_get_setting_method()
    {
        $tenant = Tenant::factory()->create([
            'settings' => [
                'company_name' => 'Test Company',
                'locale' => 'en',
            ],
        ]);

        $this->assertEquals('Test Company', $tenant->getSetting('company_name'));
        $this->assertEquals('en', $tenant->getSetting('locale'));
        $this->assertNull($tenant->getSetting('nonexistent'));
        $this->assertEquals('default', $tenant->getSetting('nonexistent', 'default'));
    }

    /**
     * Test setSetting method.
     */
    public function test_set_setting_method()
    {
        $tenant = Tenant::factory()->create(['settings' => []]);

        $result = $tenant->setSetting('company_name', 'New Company');

        $this->assertTrue($result);
        $this->assertEquals('New Company', $tenant->fresh()->getSetting('company_name'));
    }

    /**
     * Test getSettings method.
     */
    public function test_get_settings_method()
    {
        $settings = [
            'company_name' => 'Test Company',
            'locale' => 'en',
            'timezone' => 'UTC',
        ];

        $tenant = Tenant::factory()->create(['settings' => $settings]);

        $this->assertEquals($settings, $tenant->getSettings());
        $this->assertIsArray($tenant->getSettings());
    }

    /**
     * Test setSettings method.
     */
    public function test_set_settings_method()
    {
        $tenant = Tenant::factory()->create(['settings' => ['old_key' => 'old_value']]);

        $newSettings = [
            'company_name' => 'New Company',
            'locale' => 'fr',
        ];

        $result = $tenant->setSettings($newSettings);

        $this->assertTrue($result);
        $freshTenant = $tenant->fresh();
        $this->assertEquals('New Company', $freshTenant->getSetting('company_name'));
        $this->assertEquals('fr', $freshTenant->getSetting('locale'));
        $this->assertEquals('old_value', $freshTenant->getSetting('old_key')); // Old settings preserved
    }

    /**
     * Test hasSetting method.
     */
    public function test_has_setting_method()
    {
        $tenant = Tenant::factory()->create([
            'settings' => [
                'company_name' => 'Test Company',
                'locale' => null,
            ],
        ]);

        $this->assertTrue($tenant->hasSetting('company_name'));
        $this->assertTrue($tenant->hasSetting('locale')); // Key exists, value is null
        $this->assertFalse($tenant->hasSetting('nonexistent'));
    }

    /**
     * Test removeSetting method.
     */
    public function test_remove_setting_method()
    {
        $tenant = Tenant::factory()->create([
            'settings' => [
                'company_name' => 'Test Company',
                'locale' => 'en',
            ],
        ]);

        $result = $tenant->removeSetting('locale');

        $this->assertTrue($result);
        $this->assertFalse($tenant->fresh()->hasSetting('locale'));
    }

    /**
     * Test removeSetting returns false for nonexistent setting.
     */
    public function test_remove_setting_returns_false_for_nonexistent()
    {
        $tenant = Tenant::factory()->create(['settings' => []]);

        $result = $tenant->removeSetting('nonexistent');

        $this->assertFalse($result);
    }

    /**
     * Test getUrl method with domain.
     */
    public function test_get_url_with_domain()
    {
        $tenant = Tenant::factory()->create([
            'domain' => 'example.com',
        ]);

        $url = $tenant->getUrl();

        $this->assertEquals('https://example.com', $url);
    }

    /**
     * Test getUrl method with subdomain.
     */
    public function test_get_url_with_subdomain()
    {
        Config::set('tenant.central_domain', 'example.com');

        $tenant = Tenant::factory()->create([
            'subdomain' => 'mycompany',
            'domain' => null,
        ]);

        $url = $tenant->getUrl();

        $this->assertEquals('https://mycompany.example.com', $url);
    }

    /**
     * Test getUrl method with neither domain nor subdomain.
     */
    public function test_get_url_without_domain_or_subdomain()
    {
        Config::set('app.url', 'https://app.example.com');

        $tenant = Tenant::factory()->create([
            'domain' => null,
            'subdomain' => null,
        ]);

        $url = $tenant->getUrl();

        $this->assertEquals('https://app.example.com', $url);
    }

    /**
     * Test settings attribute is casted to array.
     */
    public function test_settings_attribute_is_casted_to_array()
    {
        $tenant = Tenant::factory()->create([
            'settings' => ['key' => 'value'],
        ]);

        $this->assertIsArray($tenant->settings);
        $this->assertEquals(['key' => 'value'], $tenant->settings);
    }

    /**
     * Test is_active attribute is casted to boolean.
     */
    public function test_is_active_attribute_is_casted_to_boolean()
    {
        $tenant = Tenant::factory()->create(['is_active' => 1]);

        $this->assertIsBool($tenant->is_active);
        $this->assertTrue($tenant->is_active);
    }

    /**
     * Test subscription relationship.
     */
    public function test_subscription_relationship()
    {
        $tenant = Tenant::factory()->create();
        $subscription = TenantSubscription::factory()->create([
            'tenant_id' => $tenant->id,
        ]);

        $this->assertInstanceOf(TenantSubscription::class, $tenant->subscription);
        $this->assertEquals($subscription->id, $tenant->subscription->id);
    }

    /**
     * Test usage relationship.
     */
    public function test_usage_relationship()
    {
        $tenant = Tenant::factory()->create();
        $usage = TenantUsage::factory()->create([
            'tenant_id' => $tenant->id,
        ]);

        $this->assertInstanceOf(TenantUsage::class, $tenant->usage);
        $this->assertEquals($usage->id, $tenant->usage->id);
    }

    /**
     * Test invoices relationship.
     */
    public function test_invoices_relationship()
    {
        $tenant = Tenant::factory()->create();

        $invoice1 = Invoice::factory()->create(['tenant_id' => $tenant->id]);
        $invoice2 = Invoice::factory()->create(['tenant_id' => $tenant->id]);

        $invoices = $tenant->invoices;

        $this->assertCount(2, $invoices);
        $this->assertTrue($invoices->contains($invoice1));
        $this->assertTrue($invoices->contains($invoice2));
    }

    /**
     * Test soft deletes.
     */
    public function test_soft_deletes()
    {
        $tenant = Tenant::factory()->create();

        $tenant->delete();

        $this->assertSoftDeleted('tenants', [
            'id' => $tenant->id,
        ]);

        // Tenant should not appear in regular queries
        $this->assertCount(0, Tenant::all());

        // But should appear with withTrashed
        $this->assertCount(1, Tenant::withTrashed()->get());
    }
}
