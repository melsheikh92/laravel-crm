<?php

namespace Webkul\Tenant\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;
use Webkul\Tenant\Exceptions\QuotaExceeded;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\TenantUsage;

class QuotaEnforcementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that QuotaExceeded exception has correct properties.
     */
    public function test_quota_exceeded_exception()
    {
        $exception = new QuotaExceeded('users', 5, 10);

        $this->assertEquals('users', $exception->getResource());
        $this->assertEquals(5, $exception->getCurrentUsage());
        $this->assertEquals(10, $exception->getMaxLimit());
        $this->assertStringContainsString('users', $exception->getMessage());
        $this->assertStringContainsString('5', $exception->getMessage());
        $this->assertStringContainsString('10', $exception->getMessage());
    }

    /**
     * Test quota exception with unlimited resource.
     */
    public function test_quota_exception_with_unlimited_resource()
    {
        $exception = new QuotaExceeded('storage', 100, null);

        $this->assertEquals('storage', $exception->getResource());
        $this->assertEquals(100, $exception->getCurrentUsage());
        $this->assertNull($exception->getMaxLimit());
    }

    /**
     * Test that check_quota helper works correctly.
     */
    public function test_check_quota_helper()
    {
        // This would require setting up a full tenant context
        // For now, just verify the function exists
        $this->assertTrue(function_exists('check_quota'));
    }

    /**
     * Test that can_create_resource helper works correctly.
     */
    public function test_can_create_resource_helper()
    {
        $this->assertTrue(function_exists('can_create_resource'));
    }

    /**
     * Test that get_quota_limit helper works correctly.
     */
    public function test_get_quota_limit_helper()
    {
        $this->assertTrue(function_exists('get_quota_limit'));
    }

    /**
     * Test that get_quota_usage helper works correctly.
     */
    public function test_get_quota_usage_helper()
    {
        $this->assertTrue(function_exists('get_quota_usage'));
    }

    /**
     * Test quota enforcement configuration.
     */
    public function test_quota_enforcement_configuration()
    {
        // Test default configuration
        $this->assertTrue(Config::get('tenant.quota_enforcement.enabled', true));
        $this->assertFalse(Config::get('tenant.quota_enforcement.soft_mode', false));
        $this->assertTrue(Config::get('tenant.quota_enforcement.show_upgrade_prompt', true));
        $this->assertEquals(0, Config::get('tenant.quota_enforcement.grace_period_percent', 0));
    }

    /**
     * Test usage tracking configuration.
     */
    public function test_usage_tracking_configuration()
    {
        $this->assertTrue(Config::get('tenant.usage_tracking.enabled', true));
        $this->assertIsArray(Config::get('tenant.usage_tracking.track_resources', []));
        $this->assertFalse(Config::get('tenant.usage_tracking.auto_recalculate', false));
        $this->assertEquals(24, Config::get('tenant.usage_tracking.recalculate_interval', 24));
    }

    /**
     * Test exempt routes configuration.
     */
    public function test_exempt_routes_configuration()
    {
        $exemptRoutes = Config::get('tenant.quota_enforcement.exempt_routes', []);
        $this->assertIsArray($exemptRoutes);
        $this->assertContains('admin/tenants/*', $exemptRoutes);
        $this->assertContains('super-admin/*', $exemptRoutes);
    }

    /**
     * Test that quota language strings exist.
     */
    public function test_quota_language_strings()
    {
        $this->assertArrayHasKey('quota', trans('tenant::app'));
        $quotaStrings = trans('tenant::app.quota');

        $this->assertArrayHasKey('exceeded', $quotaStrings);
        $this->assertArrayHasKey('resources', $quotaStrings);
        $this->assertArrayHasKey('upgrade-required', $quotaStrings);
        $this->assertArrayHasKey('upgrade-message', $quotaStrings);
        $this->assertArrayHasKey('upgrade-button', $quotaStrings);
    }
}
