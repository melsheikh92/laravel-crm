<?php

namespace Webkul\Tenant\Tests\Unit;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Webkul\Tenant\Models\Tenant;
use Webkul\Tenant\Models\TenantUsage;
use Webkul\User\Models\User;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Activity\Models\Activity;

class TenantUsageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that tenant usage can be created.
     */
    public function test_tenant_usage_can_be_created()
    {
        $tenant = Tenant::factory()->create();

        $usage = TenantUsage::factory()->create([
            'tenant_id' => $tenant->id,
            'users_count' => 5,
            'contacts_count' => 100,
        ]);

        $this->assertDatabaseHas('tenant_usage', [
            'tenant_id' => $tenant->id,
            'users_count' => 5,
            'contacts_count' => 100,
        ]);
    }

    /**
     * Test incrementResource method.
     */
    public function test_increment_resource_method()
    {
        $usage = TenantUsage::factory()->fresh()->create([
            'users_count' => 5,
        ]);

        $result = $usage->incrementResource('users', 2);

        $this->assertTrue($result);
        $this->assertEquals(7, $usage->fresh()->users_count);
    }

    /**
     * Test incrementResource returns false for invalid resource.
     */
    public function test_increment_resource_returns_false_for_invalid_resource()
    {
        $usage = TenantUsage::factory()->create();

        $result = $usage->incrementResource('invalid_resource');

        $this->assertFalse($result);
    }

    /**
     * Test decrementResource method.
     */
    public function test_decrement_resource_method()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 10,
        ]);

        $result = $usage->decrementResource('users', 3);

        $this->assertTrue($result);
        $this->assertEquals(7, $usage->fresh()->users_count);
    }

    /**
     * Test decrementResource returns false for invalid resource.
     */
    public function test_decrement_resource_returns_false_for_invalid_resource()
    {
        $usage = TenantUsage::factory()->create();

        $result = $usage->decrementResource('invalid_resource');

        $this->assertFalse($result);
    }

    /**
     * Test getResourceCount method.
     */
    public function test_get_resource_count_method()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 5,
            'contacts_count' => 100,
        ]);

        $this->assertEquals(5, $usage->getResourceCount('users'));
        $this->assertEquals(100, $usage->getResourceCount('contacts'));
        $this->assertEquals(0, $usage->getResourceCount('nonexistent'));
    }

    /**
     * Test touchLastCalculated method.
     */
    public function test_touch_last_calculated_method()
    {
        $usage = TenantUsage::factory()->create([
            'last_calculated_at' => '2024-01-01 00:00:00',
        ]);

        $result = $usage->touchLastCalculated();

        $this->assertTrue($result);
        $this->assertGreaterThan(
            Carbon::parse('2024-01-01 00:00:00'),
            $usage->fresh()->last_calculated_at
        );
    }

    /**
     * Test getUsagePercentages method.
     */
    public function test_get_usage_percentages_method()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 50,
            'contacts_count' => 500,
            'leads_count' => 1000,
        ]);

        $limits = [
            'users' => 100,
            'contacts' => 1000,
            'leads' => null, // Unlimited
        ];

        $percentages = $usage->getUsagePercentages($limits);

        $this->assertEquals(50, $percentages['users']); // 50/100 = 50%
        $this->assertEquals(50, $percentages['contacts']); // 500/1000 = 50%
        $this->assertEquals(0, $percentages['leads']); // Unlimited
    }

    /**
     * Test getUsagePercentages caps at 100%.
     */
    public function test_get_usage_percentages_caps_at_100()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 150, // Over limit
        ]);

        $limits = [
            'users' => 100,
        ];

        $percentages = $usage->getUsagePercentages($limits);

        $this->assertEquals(100, $percentages['users']);
    }

    /**
     * Test hasExceededLimits method.
     */
    public function test_has_exceeded_limits_method()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 50,
            'contacts_count' => 1500, // Over limit
        ]);

        $limits = [
            'users' => 100,
            'contacts' => 1000,
            'leads' => null, // Unlimited
        ];

        $this->assertTrue($usage->hasExceededLimits($limits));
    }

    /**
     * Test hasExceededLimits returns false when within limits.
     */
    public function test_has_exceeded_limits_returns_false_when_within_limits()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 50,
            'contacts_count' => 500,
        ]);

        $limits = [
            'users' => 100,
            'contacts' => 1000,
        ];

        $this->assertFalse($usage->hasExceededLimits($limits));
    }

    /**
     * Test getExceededResource method.
     */
    public function test_get_exceeded_resource_method()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 50,
            'contacts_count' => 1500, // Over limit
            'leads_count' => 500,
        ]);

        $limits = [
            'users' => 100,
            'contacts' => 1000,
            'leads' => 1000,
        ];

        $exceeded = $usage->getExceededResource($limits);

        $this->assertEquals('contacts', $exceeded);
    }

    /**
     * Test getExceededResource returns null when no limits exceeded.
     */
    public function test_get_exceeded_resource_returns_null_when_no_exceeded()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => 50,
            'contacts_count' => 500,
        ]);

        $limits = [
            'users' => 100,
            'contacts' => 1000,
        ];

        $exceeded = $usage->getExceededResource($limits);

        $this->assertNull($exceeded);
    }

    /**
     * Test recalculate method.
     */
    public function test_recalculate_method()
    {
        $tenant = Tenant::factory()->create();
        $usage = TenantUsage::factory()->create([
            'tenant_id' => $tenant->id,
            'users_count' => 0,
            'contacts_count' => 0,
        ]);

        // Create some tenant-scoped records
        User::factory()->count(3)->create(['tenant_id' => $tenant->id]);
        Person::factory()->count(10)->create(['tenant_id' => $tenant->id]);

        $result = $usage->recalculate();

        $this->assertTrue($result);
        $this->assertEquals(3, $usage->fresh()->users_count);
        $this->assertEquals(10, $usage->fresh()->contacts_count);
    }

    /**
     * Test recalculate method updates last_calculated_at.
     */
    public function test_recalculate_updates_last_calculated_at()
    {
        $tenant = Tenant::factory()->create();
        $usage = TenantUsage::factory()->create([
            'tenant_id' => $tenant->id,
            'last_calculated_at' => Carbon::now()->subHour(),
        ]);

        $usage->recalculate();

        $this->assertGreaterThan(
            Carbon::now()->subMinute(),
            $usage->fresh()->last_calculated_at
        );
    }

    /**
     * Test forTenant scope.
     */
    public function test_for_tenant_scope()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        TenantUsage::factory()->create(['tenant_id' => $tenant1->id]);
        TenantUsage::factory()->create(['tenant_id' => $tenant2->id]);
        TenantUsage::factory()->create(['tenant_id' => $tenant1->id]);

        $tenant1Usage = TenantUsage::forTenant($tenant1->id)->get();

        $this->assertCount(2, $tenant1Usage);
        $tenant1Usage->each(function ($usage) use ($tenant1) {
            $this->assertEquals($tenant1->id, $usage->tenant_id);
        });
    }

    /**
     * Test getOrCreateForTenant method when usage exists.
     */
    public function test_get_or_create_for_tenant_when_exists()
    {
        $tenant = Tenant::factory()->create();
        $existingUsage = TenantUsage::factory()->create([
            'tenant_id' => $tenant->id,
            'users_count' => 5,
        ]);

        $usage = TenantUsage::getOrCreateForTenant($tenant->id);

        $this->assertEquals($existingUsage->id, $usage->id);
        $this->assertEquals(5, $usage->users_count);
    }

    /**
     * Test getOrCreateForTenant method when usage doesn't exist.
     */
    public function test_get_or_create_for_tenant_when_not_exists()
    {
        $tenant = Tenant::factory()->create();

        $usage = TenantUsage::getOrCreateForTenant($tenant->id);

        $this->assertInstanceOf(TenantUsage::class, $usage);
        $this->assertEquals($tenant->id, $usage->tenant_id);
        $this->assertEquals(0, $usage->users_count);
        $this->assertEquals(0, $usage->contacts_count);
    }

    /**
     * Test tenant relationship.
     */
    public function test_tenant_relationship()
    {
        $tenant = Tenant::factory()->create();
        $usage = TenantUsage::factory()->create(['tenant_id' => $tenant->id]);

        $this->assertInstanceOf(Tenant::class, $usage->tenant);
        $this->assertEquals($tenant->id, $usage->tenant->id);
    }

    /**
     * Test counts are casted to integer.
     */
    public function test_counts_are_casted_to_integer()
    {
        $usage = TenantUsage::factory()->create([
            'users_count' => '10',
            'contacts_count' => '100',
        ]);

        $this->assertIsInt($usage->users_count);
        $this->assertIsInt($usage->contacts_count);
    }

    /**
     * Test last_calculated_at is casted to datetime.
     */
    public function test_last_calculated_at_is_casted_to_datetime()
    {
        $usage = TenantUsage::factory()->create([
            'last_calculated_at' => '2024-01-01 12:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $usage->last_calculated_at);
    }

    /**
     * Test fresh usage state.
     */
    public function test_fresh_usage_state()
    {
        $usage = TenantUsage::factory()->fresh()->create();

        $this->assertEquals(0, $usage->users_count);
        $this->assertEquals(0, $usage->contacts_count);
        $this->assertEquals(0, $usage->leads_count);
        $this->assertEquals(0, $usage->activities_count);
        $this->assertEquals(0, $usage->storage_used_mb);
    }
}
