<?php

namespace Webkul\Tenant\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantSetting;

class TenantSettingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a tenant setting can be created.
     */
    public function test_tenant_setting_can_be_created()
    {
        $tenant = Tenant::factory()->create();

        $setting = TenantSetting::factory()->create([
            'tenant_id' => $tenant->id,
            'key' => 'company_name',
            'value' => 'Test Company',
            'type' => 'string',
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'company_name',
            'value' => 'Test Company',
            'type' => 'string',
        ]);
    }

    /**
     * Test forKey scope.
     */
    public function test_for_key_scope()
    {
        $tenant = Tenant::factory()->create();

        TenantSetting::factory()->create([
            'tenant_id' => $tenant->id,
            'key' => 'company_name',
        ]);

        TenantSetting::factory()->create([
            'tenant_id' => $tenant->id,
            'key' => 'locale',
        ]);

        $settings = TenantSetting::forKey('company_name')->get();

        $this->assertCount(1, $settings);
        $this->assertEquals('company_name', $settings->first()->key);
    }

    /**
     * Test ofType scope.
     */
    public function test_of_type_scope()
    {
        $tenant = Tenant::factory()->create();

        TenantSetting::factory()->stringType()->create(['tenant_id' => $tenant->id]);
        TenantSetting::factory()->stringType()->create(['tenant_id' => $tenant->id]);
        TenantSetting::factory()->integerType()->create(['tenant_id' => $tenant->id]);

        $stringSettings = TenantSetting::ofType('string')->get();

        $this->assertCount(2, $stringSettings);
        $stringSettings->each(function ($setting) {
            $this->assertEquals('string', $setting->type);
        });
    }

    /**
     * Test getTypedValue with string type.
     */
    public function test_get_typed_value_with_string_type()
    {
        $setting = TenantSetting::factory()->stringType()->create([
            'value' => 'Test Company',
        ]);

        $this->assertEquals('Test Company', $setting->getTypedValue());
        $this->assertIsString($setting->getTypedValue());
    }

    /**
     * Test getTypedValue with integer type.
     */
    public function test_get_typed_value_with_integer_type()
    {
        $setting = TenantSetting::factory()->integerType()->create([
            'value' => '42',
        ]);

        $this->assertEquals(42, $setting->getTypedValue());
        $this->assertIsInt($setting->getTypedValue());
    }

    /**
     * Test getTypedValue with boolean type (true).
     */
    public function test_get_typed_value_with_boolean_type_true()
    {
        $setting = TenantSetting::factory()->booleanType()->create([
            'value' => '1',
        ]);

        $this->assertTrue($setting->getTypedValue());
        $this->assertIsBool($setting->getTypedValue());
    }

    /**
     * Test getTypedValue with boolean type (false).
     */
    public function test_get_typed_value_with_boolean_type_false()
    {
        $setting = TenantSetting::factory()->booleanType()->create([
            'value' => '0',
        ]);

        $this->assertFalse($setting->getTypedValue());
        $this->assertIsBool($setting->getTypedValue());
    }

    /**
     * Test getTypedValue with JSON type.
     */
    public function test_get_typed_value_with_json_type()
    {
        $array = ['option1' => 'value1', 'option2' => 'value2'];
        $setting = TenantSetting::factory()->jsonType()->create([
            'value' => json_encode($array),
        ]);

        $this->assertEquals($array, $setting->getTypedValue());
        $this->assertIsArray($setting->getTypedValue());
    }

    /**
     * Test getTypedValue with default value.
     */
    public function test_get_typed_value_with_default()
    {
        $setting = TenantSetting::factory()->create([
            'value' => null,
        ]);

        $this->assertEquals('default', $setting->getTypedValue('default'));
    }

    /**
     * Test getTypedValue with empty string returns default.
     */
    public function test_get_typed_value_with_empty_string_returns_default()
    {
        $setting = TenantSetting::factory()->create([
            'value' => '',
        ]);

        $this->assertEquals('default', $setting->getTypedValue('default'));
    }

    /**
     * Test setTypedValue with string type.
     */
    public function test_set_typed_value_with_string_type()
    {
        $setting = new TenantSetting();
        $setting->setTypedValue('Test Company', 'string');

        $this->assertEquals('string', $setting->type);
        $this->assertEquals('Test Company', $setting->value);
    }

    /**
     * Test setTypedValue with integer type.
     */
    public function test_set_typed_value_with_integer_type()
    {
        $setting = new TenantSetting();
        $setting->setTypedValue(42, 'integer');

        $this->assertEquals('integer', $setting->type);
        $this->assertEquals(42, $setting->value);
    }

    /**
     * Test setTypedValue with boolean type (true).
     */
    public function test_set_typed_value_with_boolean_type_true()
    {
        $setting = new TenantSetting();
        $setting->setTypedValue(true, 'boolean');

        $this->assertEquals('boolean', $setting->type);
        $this->assertEquals('1', $setting->value);
    }

    /**
     * Test setTypedValue with boolean type (false).
     */
    public function test_set_typed_value_with_boolean_type_false()
    {
        $setting = new TenantSetting();
        $setting->setTypedValue(false, 'boolean');

        $this->assertEquals('boolean', $setting->type);
        $this->assertEquals('0', $setting->value);
    }

    /**
     * Test setTypedValue with JSON type.
     */
    public function test_set_typed_value_with_json_type()
    {
        $array = ['key' => 'value'];
        $setting = new TenantSetting();
        $setting->setTypedValue($array, 'json');

        $this->assertEquals('json', $setting->type);
        $this->assertEquals(json_encode($array), $setting->value);
    }

    /**
     * Test setTypedValue with array type (alias for json).
     */
    public function test_set_typed_value_with_array_type()
    {
        $array = ['item1', 'item2'];
        $setting = new TenantSetting();
        $setting->setTypedValue($array, 'array');

        $this->assertEquals('array', $setting->type);
        $this->assertEquals(json_encode($array), $setting->value);
    }

    /**
     * Test tenant relationship.
     */
    public function test_tenant_relationship()
    {
        $tenant = Tenant::factory()->create();
        $setting = TenantSetting::factory()->create(['tenant_id' => $tenant->id]);

        $this->assertInstanceOf(Tenant::class, $setting->tenant);
        $this->assertEquals($tenant->id, $setting->tenant->id);
    }

    /**
     * Test unique constraint on tenant_id + key.
     */
    public function test_unique_constraint_on_tenant_id_and_key()
    {
        $tenant = Tenant::factory()->create();

        TenantSetting::factory()->create([
            'tenant_id' => $tenant->id,
            'key' => 'company_name',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        TenantSetting::factory()->create([
            'tenant_id' => $tenant->id,
            'key' => 'company_name',
        ]);
    }

    /**
     * Test same key can be used for different tenants.
     */
    public function test_same_key_can_be_used_for_different_tenants()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $setting1 = TenantSetting::factory()->create([
            'tenant_id' => $tenant1->id,
            'key' => 'company_name',
        ]);

        $setting2 = TenantSetting::factory()->create([
            'tenant_id' => $tenant2->id,
            'key' => 'company_name',
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant1->id,
            'key' => 'company_name',
        ]);

        $this->assertDatabaseHas('tenant_settings', [
            'tenant_id' => $tenant2->id,
            'key' => 'company_name',
        ]);
    }

    /**
     * Test bool type alias for boolean.
     */
    public function test_get_typed_value_with_bool_type_alias()
    {
        $setting = new TenantSetting();
        $setting->type = 'bool';
        $setting->value = '1';

        $this->assertTrue($setting->getTypedValue());
    }

    /**
     * Test int type alias for integer.
     */
    public function test_get_typed_value_with_int_type_alias()
    {
        $setting = new TenantSetting();
        $setting->type = 'int';
        $setting->value = '42';

        $this->assertEquals(42, $setting->getTypedValue());
    }

    /**
     * Test double type alias for float.
     */
    public function test_get_typed_value_with_double_type_alias()
    {
        $setting = new TenantSetting();
        $setting->type = 'double';
        $setting->value = '3.14';

        $this->assertEquals(3.14, $setting->getTypedValue());
    }
}
