<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use Webkul\Tenant\Contracts\Tenant as TenantContract;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSetting;
use Webkul\Tenant\Services\TenantManager;
use Webkul\Tenant\Services\TenantSettings;

class TenantSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var \Webkul\Tenant\Models\Tenant
     */
    protected $tenant;

    /**
     * @var \Webkul\Tenant\Services\TenantSettings
     */
    protected $settings;

    /**
     * Set up test dependencies.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Create test tenant
        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'domain' => 'test.example.com',
            'is_active' => true,
        ]);

        // Create settings instance
        $this->settings = new TenantSettings($this->tenant);
    }

    /**
     * Test getting a setting value.
     *
     * @return void
     */
    public function test_get_setting_value()
    {
        // Create a setting
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'test_key',
            'value' => 'test_value',
            'type' => 'string',
        ]);

        $value = $this->settings->get('test_key');

        $this->assertEquals('test_value', $value);
    }

    /**
     * Test getting a non-existent setting returns default.
     *
     * @return void
     */
    public function test_get_nonexistent_setting_returns_default()
    {
        $value = $this->settings->get('nonexistent_key', 'default_value');

        $this->assertEquals('default_value', $value);
    }

    /**
     * Test setting a value.
     *
     * @return void
     */
    public function test_set_setting_value()
    {
        $result = $this->settings->set('new_key', 'new_value');

        $this->assertTrue($result);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $this->tenant->id,
            'key' => 'new_key',
            'value' => 'new_value',
            'type' => 'string',
        ]);

        $value = $this->settings->get('new_key');
        $this->assertEquals('new_value', $value);
    }

    /**
     * Test updating an existing setting.
     *
     * @return void
     */
    public function test_update_existing_setting()
    {
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'update_key',
            'value' => 'old_value',
            'type' => 'string',
        ]);

        $this->settings->set('update_key', 'new_value');

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $this->tenant->id,
            'key' => 'update_key',
            'value' => 'new_value',
        ]);

        $value = $this->settings->get('update_key');
        $this->assertEquals('new_value', $value);
    }

    /**
     * Test checking if setting exists.
     *
     * @return void
     */
    public function test_has_setting()
    {
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'exists_key',
            'value' => 'value',
            'type' => 'string',
        ]);

        $this->assertTrue($this->settings->has('exists_key'));
        $this->assertFalse($this->settings->has('nonexistent_key'));
    }

    /**
     * Test forgetting a setting.
     *
     * @return void
     */
    public function test_forget_setting()
    {
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'forget_key',
            'value' => 'value',
            'type' => 'string',
        ]);

        $result = $this->settings->forget('forget_key');

        $this->assertTrue($result);

        $this->assertDatabaseMissing('tenant_settings', [
            'tenant_id' => $this->tenant->id,
            'key' => 'forget_key',
        ]);

        $this->assertFalse($this->settings->has('forget_key'));
    }

    /**
     * Test getting all settings.
     *
     * @return void
     */
    public function test_get_all_settings()
    {
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'key1',
            'value' => 'value1',
            'type' => 'string',
        ]);

        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'key2',
            'value' => 'value2',
            'type' => 'string',
        ]);

        $all = $this->settings->all();

        $this->assertIsArray($all);
        $this->assertArrayHasKey('key1', $all);
        $this->assertArrayHasKey('key2', $all);
        $this->assertEquals('value1', $all['key1']);
        $this->assertEquals('value2', $all['key2']);
    }

    /**
     * Test setting multiple values.
     *
     * @return void
     */
    public function test_set_multiple_settings()
    {
        $result = $this->settings->setMultiple([
            'key1' => 'value1',
            'key2' => 'value2',
            'key3' => 'value3',
        ]);

        $this->assertTrue($result);

        $this->assertEquals('value1', $this->settings->get('key1'));
        $this->assertEquals('value2', $this->settings->get('key2'));
        $this->assertEquals('value3', $this->settings->get('key3'));
    }

    /**
     * Test getting multiple values.
     *
     * @return void
     */
    public function test_get_multiple_settings()
    {
        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'key1',
            'value' => 'value1',
            'type' => 'string',
        ]);

        TenantSetting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'key2',
            'value' => 'value2',
            'type' => 'string',
        ]);

        $values = $this->settings->getMultiple(['key1', 'key2', 'key3'], 'default');

        $this->assertIsArray($values);
        $this->assertEquals('value1', $values['key1']);
        $this->assertEquals('value2', $values['key2']);
        $this->assertEquals('default', $values['key3']);
    }

    /**
     * Test integer type casting.
     *
     * @return void
     */
    public function test_integer_type_casting()
    {
        $this->settings->set('count', 42, 'integer');

        $value = $this->settings->get('count');

        $this->assertIsInt($value);
        $this->assertSame(42, $value);
    }

    /**
     * Test float type casting.
     *
     * @return void
     */
    public function test_float_type_casting()
    {
        $this->settings->set('price', 19.99, 'float');

        $value = $this->settings->get('price');

        $this->assertIsFloat($value);
        $this->assertSame(19.99, $value);
    }

    /**
     * Test boolean type casting.
     *
     * @return void
     */
    public function test_boolean_type_casting()
    {
        $this->settings->set('enabled', true, 'boolean');
        $this->settings->set('disabled', false, 'boolean');

        $enabled = $this->settings->get('enabled');
        $disabled = $this->settings->get('disabled');

        $this->assertIsBool($enabled);
        $this->assertIsBool($disabled);
        $this->assertTrue($enabled);
        $this->assertFalse($disabled);
    }

    /**
     * Test JSON type casting.
     *
     * @return void
     */
    public function test_json_type_casting()
    {
        $data = ['foo' => 'bar', 'count' => 42];

        $this->settings->set('config', $data, 'json');

        $value = $this->settings->get('config');

        $this->assertIsArray($value);
        $this->assertEquals($data, $value);
        $this->assertEquals('bar', $value['foo']);
        $this->assertEquals(42, $value['count']);
    }

    /**
     * Test caching of settings.
     *
     * @return void
     */
    public function test_caching_settings()
    {
        // Enable caching for test
        config(['tenant.cache.enabled' => true]);

        $this->settings->set('cache_test', 'cached_value');

        $cacheKey = $this->settings->getCacheKey('cache_test');

        // Verify value is cached
        $this->assertTrue(Cache::has($cacheKey));

        // Get from cache
        $cachedValue = Cache::get($cacheKey);
        $this->assertEquals('cached_value', $cachedValue);

        // Clear cache
        $this->settings->clearCache('cache_test');

        // Verify cache is cleared
        $this->assertFalse(Cache::has($cacheKey));
    }

    /**
     * Test default value fallback.
     *
     * @return void
     */
    public function test_default_value_fallback()
    {
        // Test default from config
        $locale = $this->settings->get('locale');
        $this->assertEquals('en', $locale);

        // Test nested default
        $primaryColor = $this->settings->get('branding.primary_color');
        $this->assertEquals('#4F46E5', $primaryColor);

        // Test custom default
        $custom = $this->settings->get('nonexistent', 'custom_default');
        $this->assertEquals('custom_default', $custom);
    }

    /**
     * Test setting with no tenant.
     *
     * @return void
     */
    public function test_operations_with_no_tenant()
    {
        $settings = new TenantSettings(null);

        // Get returns default
        $value = $settings->get('any_key', 'default');
        $this->assertEquals('default', $value);

        // Set returns false
        $result = $settings->set('key', 'value');
        $this->assertFalse($result);

        // Has checks defaults
        $hasLocale = $settings->has('locale');
        $this->assertTrue($hasLocale);

        // Forget returns false
        $result = $settings->forget('key');
        $this->assertFalse($result);
    }

    /**
     * Test forTenant static method.
     *
     * @return void
     */
    public function test_for_tenant_static_method()
    {
        $anotherTenant = Tenant::create([
            'name' => 'Another Tenant',
            'domain' => 'another.example.com',
            'is_active' => true,
        ]);

        $this->settings->set('specific_key', 'specific_value');

        $anotherSettings = TenantSettings::forTenant($anotherTenant->id);
        $anotherSettings->set('specific_key', 'another_value');

        $this->assertEquals('specific_value', $this->settings->get('specific_key'));
        $this->assertEquals('another_value', $anotherSettings->get('specific_key'));
    }

    /**
     * Test setTenant method.
     *
     * @return void
     */
    public function test_set_tenant_method()
    {
        $anotherTenant = Tenant::create([
            'name' => 'Another Tenant',
            'domain' => 'another.example.com',
            'is_active' => true,
        ]);

        $this->settings->set('key1', 'value1');

        $this->settings->setTenant($anotherTenant->id);
        $this->settings->set('key1', 'value2');

        $this->assertEquals('value2', $this->settings->get('key1'));

        // Switch back
        $this->settings->setTenant($this->tenant->id);
        $this->assertEquals('value1', $this->settings->get('key1'));
    }

    /**
     * Test helper functions.
     *
     * @return void
     */
    public function test_helper_functions()
    {
        // Set tenant context
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($this->tenant);

        // Test tenant_setting helper
        $this->settings->set('helper_test', 'helper_value');
        $value = tenant_setting('helper_test');
        $this->assertEquals('helper_value', $value);

        // Test set_tenant_setting helper
        set_tenant_setting('helper_set_test', 'set_value');
        $this->assertEquals('set_value', tenant_setting('helper_set_test'));

        // Test has_tenant_setting helper
        $this->assertTrue(has_tenant_setting('helper_set_test'));
        $this->assertFalse(has_tenant_setting('nonexistent'));

        // Test forget_tenant_setting helper
        $result = forget_tenant_setting('helper_set_test');
        $this->assertTrue($result);
        $this->assertFalse(has_tenant_setting('helper_set_test'));
    }

    /**
     * Get cache key for testing (needs to be public or use reflection).
     *
     * @param  string  $key
     * @return string
     */
    protected function getCacheKey(string $key): string
    {
        $prefix = config('tenant.cache.prefix', 'tenant:');

        return sprintf('%s%d:%s', $prefix, $this->tenant->id, $key);
    }
}
