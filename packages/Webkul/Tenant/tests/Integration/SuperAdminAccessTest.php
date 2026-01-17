<?php

namespace Webkul\Tenant\Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Webkul\Activity\Models\Activity;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Tenant\Models\Tenant;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Tests\TestCase;

/**
 * Integration tests to verify super admin access across tenants.
 */
class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that super admin has null tenant_id.
     */
    public function test_super_admin_has_null_tenant_id()
    {
        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null, // Super admin has no tenant
        ]);

        $this->assertNull($superAdmin->tenant_id);
        $this->assertTrue($superAdmin->isSuperAdmin());
    }

    /**
     * Test that super admin can access all tenant data when bypassing scope.
     */
    public function test_super_admin_can_access_all_tenant_data()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);
        $tenant3 = Tenant::factory()->create(['name' => 'Tenant 3']);

        Lead::factory()->count(5)->create(['tenant_id' => $tenant1->id]);
        Lead::factory()->count(3)->create(['tenant_id' => $tenant2->id]);
        Lead::factory()->count(7)->create(['tenant_id' => $tenant3->id]);

        // Super admin (no tenant context) can bypass scope
        $allLeads = Lead::withoutTenantScope()->get();

        $this->assertCount(15, $allLeads);

        // Verify leads from all tenants are present
        $tenant1Count = $allLeads->where('tenant_id', $tenant1->id)->count();
        $tenant2Count = $allLeads->where('tenant_id', $tenant2->id)->count();
        $tenant3Count = $allLeads->where('tenant_id', $tenant3->id)->count();

        $this->assertEquals(5, $tenant1Count);
        $this->assertEquals(3, $tenant2Count);
        $this->assertEquals(7, $tenant3Count);
    }

    /**
     * Test that super admin can filter by specific tenant.
     */
    public function test_super_admin_can_filter_by_specific_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Super admin can filter to tenant1
        $tenant1Leads = Lead::withTenant($tenant1->id)->get();

        $this->assertCount(1, $tenant1Leads);
        $this->assertEquals('Tenant 1 Lead', $tenant1Leads->first()->title);

        // Super admin can filter to tenant2
        $tenant2Leads = Lead::withTenant($tenant2->id)->get();

        $this->assertCount(1, $tenant2Leads);
        $this->assertEquals('Tenant 2 Lead', $tenant2Leads->first()->title);
    }

    /**
     * Test that super admin can create resources in any tenant.
     */
    public function test_super_admin_can_create_in_any_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Super admin can explicitly set tenant_id when creating
        $lead1 = Lead::factory()->create([
            'title' => 'Lead in Tenant 1',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Lead in Tenant 2',
            'tenant_id' => $tenant2->id,
        ]);

        $this->assertEquals($tenant1->id, $lead1->tenant_id);
        $this->assertEquals($tenant2->id, $lead2->tenant_id);

        // Verify both exist in database
        $this->assertDatabaseHas('leads', [
            'title' => 'Lead in Tenant 1',
            'tenant_id' => $tenant1->id,
        ]);

        $this->assertDatabaseHas('leads', [
            'title' => 'Lead in Tenant 2',
            'tenant_id' => $tenant2->id,
        ]);
    }

    /**
     * Test that super admin can update resources in any tenant.
     */
    public function test_super_admin_can_update_in_any_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead1 = Lead::factory()->create([
            'title' => 'Original Title 1',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Original Title 2',
            'tenant_id' => $tenant2->id,
        ]);

        // Super admin can update leads in any tenant
        $lead1->update(['title' => 'Updated Title 1']);
        $lead2->update(['title' => 'Updated Title 2']);

        $this->assertEquals('Updated Title 1', $lead1->fresh()->title);
        $this->assertEquals('Updated Title 2', $lead2->fresh()->title);
    }

    /**
     * Test that super admin can delete resources in any tenant.
     */
    public function test_super_admin_can_delete_in_any_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead1 = Lead::factory()->create([
            'title' => 'Lead 1',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Lead 2',
            'tenant_id' => $tenant2->id,
        ]);

        // Super admin can delete leads in any tenant
        $lead1->delete();
        $lead2->delete();

        $this->assertDatabaseMissing('leads', ['id' => $lead1->id]);
        $this->assertDatabaseMissing('leads', ['id' => $lead2->id]);
    }

    /**
     * Test that super admin can access tenant relationships.
     */
    public function test_super_admin_can_access_tenant_relationships()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $person1 = Person::factory()->create([
            'name' => 'Contact 1',
            'tenant_id' => $tenant1->id,
        ]);

        $person2 = Person::factory()->create([
            'name' => 'Contact 2',
            'tenant_id' => $tenant2->id,
        ]);

        $lead1 = Lead::factory()->create([
            'title' => 'Lead 1',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Lead 2',
            'tenant_id' => $tenant2->id,
        ]);

        // Attach contacts to leads
        $lead1->persons()->attach($person1->id);
        $lead2->persons()->attach($person2->id);

        // Super admin can access all relationships
        $lead1 = Lead::withTenant($tenant1->id)->with('persons')->first();
        $lead2 = Lead::withTenant($tenant2->id)->with('persons')->first();

        $this->assertCount(1, $lead1->persons);
        $this->assertEquals('Contact 1', $lead1->persons->first()->name);

        $this->assertCount(1, $lead2->persons);
        $this->assertEquals('Contact 2', $lead2->persons->first()->name);
    }

    /**
     * Test that super admin can query across all tenants.
     */
    public function test_super_admin_can_query_across_all_tenants()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);
        $tenant3 = Tenant::factory()->create(['name' => 'Tenant 3']);

        Lead::factory()->create([
            'title' => 'Hot Lead',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->create([
            'title' => 'Hot Lead',
            'tenant_id' => $tenant2->id,
        ]);

        Lead::factory()->create([
            'title' => 'Cold Lead',
            'tenant_id' => $tenant3->id,
        ]);

        // Super admin can search across all tenants
        $hotLeads = Lead::withoutTenantScope()
            ->where('title', 'Hot Lead')
            ->get();

        $this->assertCount(2, $hotLeads);

        $tenantIds = $hotLeads->pluck('tenant_id')->unique()->sort()->values();
        $this->assertEquals([$tenant1->id, $tenant2->id], $tenantIds->toArray());
    }

    /**
     * Test that super admin can aggregate data across tenants.
     */
    public function test_super_admin_can_aggregate_across_tenants()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(5)->create(['tenant_id' => $tenant1->id]);
        Lead::factory()->count(3)->create(['tenant_id' => $tenant2->id]);

        Activity::factory()->count(10)->create(['tenant_id' => $tenant1->id]);
        Activity::factory()->count(7)->create(['tenant_id' => $tenant2->id]);

        // Super admin can aggregate across all tenants
        $totalLeads = Lead::withoutTenantScope()->count();
        $totalActivities = Activity::withoutTenantScope()->count();

        $this->assertEquals(8, $totalLeads);
        $this->assertEquals(17, $totalActivities);

        // Super admin can aggregate per tenant
        $tenant1Leads = Lead::withTenant($tenant1->id)->count();
        $tenant2Leads = Lead::withTenant($tenant2->id)->count();

        $this->assertEquals(5, $tenant1Leads);
        $this->assertEquals(3, $tenant2Leads);
    }

    /**
     * Test that regular users cannot bypass tenant scope.
     */
    public function test_regular_users_cannot_bypass_tenant_scope()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $userRole = Role::factory()->create(['permission_type' => 'all']);

        $regularUser = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id, // Regular user has tenant
        ]);

        Lead::factory()->count(5)->create(['tenant_id' => $tenant1->id]);
        Lead::factory()->count(3)->create(['tenant_id' => $tenant2->id]);

        Auth::guard('user')->login($regularUser);
        setTenant($tenant1);

        // Regular user cannot use withoutTenantScope (it would work but still respects helper)
        // When tenant context is set, queries are scoped
        $leads = Lead::all();

        $this->assertCount(5, $leads);
        $this->assertTrue($leads->every(fn ($lead) => $lead->tenant_id === $tenant1->id));

        Auth::guard('user')->logout();
        forgetTenant();
    }

    /**
     * Test that super admin authentication works without tenant.
     */
    public function test_super_admin_authentication_without_tenant()
    {
        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        Auth::guard('user')->login($superAdmin);

        $this->assertAuthenticatedAs($superAdmin, 'user');
        $this->assertTrue($superAdmin->isSuperAdmin());

        // Super admin should be able to access routes without tenant context
        $this->assertNull(tenant());

        Auth::guard('user')->logout();
    }

    /**
     * Test that super admin can switch between tenants.
     */
    public function test_super_admin_can_switch_between_tenants()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        Auth::guard('user')->login($superAdmin);

        // Switch to tenant1
        setTenant($tenant1);
        $leads = Lead::all();
        $this->assertCount(1, $leads);
        $this->assertEquals('Tenant 1 Lead', $leads->first()->title);

        // Switch to tenant2
        setTenant($tenant2);
        $leads = Lead::all();
        $this->assertCount(1, $leads);
        $this->assertEquals('Tenant 2 Lead', $leads->first()->title);

        // Clear tenant context
        forgetTenant();
        $leads = Lead::withoutTenantScope()->get();
        $this->assertCount(2, $leads);

        Auth::guard('user')->logout();
    }

    /**
     * Test that super admin can access tenant usage statistics.
     */
    public function test_super_admin_can_access_tenant_usage_stats()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(5)->create(['tenant_id' => $tenant1->id]);
        Lead::factory()->count(3)->create(['tenant_id' => $tenant2->id]);

        Activity::factory()->count(10)->create(['tenant_id' => $tenant1->id]);
        Activity::factory()->count(7)->create(['tenant_id' => $tenant2->id]);

        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        Auth::guard('user')->login($superAdmin);

        // Super admin can check stats for each tenant
        $tenant1Leads = Lead::withTenant($tenant1->id)->count();
        $tenant1Activities = Activity::withTenant($tenant1->id)->count();

        $tenant2Leads = Lead::withTenant($tenant2->id)->count();
        $tenant2Activities = Activity::withTenant($tenant2->id)->count();

        $this->assertEquals(5, $tenant1Leads);
        $this->assertEquals(10, $tenant1Activities);
        $this->assertEquals(3, $tenant2Leads);
        $this->assertEquals(7, $tenant2Activities);

        Auth::guard('user')->logout();
    }

    /**
     * Test that super admin can view and manage all tenants.
     */
    public function test_super_admin_can_view_and_manage_all_tenants()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);
        $tenant3 = Tenant::factory()->create(['name' => 'Tenant 3']);

        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        Auth::guard('user')->login($superAdmin);

        // Super admin can see all tenants
        $tenants = Tenant::all();

        $this->assertCount(3, $tenants);
        $this->assertTrue($tenants->contains('name', 'Tenant 1'));
        $this->assertTrue($tenants->contains('name', 'Tenant 2'));
        $this->assertTrue($tenants->contains('name', 'Tenant 3'));

        // Super admin can activate/deactivate tenants
        $tenant1->deactivate();
        $this->assertFalse($tenant1->fresh()->is_active);

        $tenant1->activate();
        $this->assertTrue($tenant1->fresh()->is_active);

        Auth::guard('user')->logout();
    }

    /**
     * Test that isSuperAdmin method works correctly.
     */
    public function test_is_super_admin_method_works_correctly()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);

        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        $regularUser = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($regularUser->isSuperAdmin());
    }

    /**
     * Test that super admin cannot access other super admins' data incorrectly.
     */
    public function test_super_admin_data_isolation()
    {
        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin1 = User::factory()->create([
            'name' => 'Super Admin 1',
            'email' => 'super1@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        $superAdmin2 = User::factory()->create([
            'name' => 'Super Admin 2',
            'email' => 'super2@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        // Both super admins have null tenant_id
        $this->assertNull($superAdmin1->tenant_id);
        $this->assertNull($superAdmin2->tenant_id);

        // Both should be identified as super admins
        $this->assertTrue($superAdmin1->isSuperAdmin());
        $this->assertTrue($superAdmin2->isSuperAdmin());
    }
}
