<?php

namespace Webkul\Admin\Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Webkul\Admin\Bouncer;
use Webkul\Lead\Models\Lead;
use Webkul\Tenant\Models\Tenant;
use Webkul\User\Models\User;
use Webkul\User\Models\Role;
use Tests\TestCase;

/**
 * Integration tests to verify tenant authorization in real-world scenarios.
 */
class TenantAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that users cannot view leads from other tenants.
     */
    public function test_user_cannot_view_other_tenant_leads()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create leads in both tenants
        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'all',
        ]);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
            'view_permission' => 'global',
        ]);

        // Act as user1 in tenant1 context
        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // User should only see their tenant's leads
        $leads = Lead::all();

        $this->assertCount(1, $leads);
        $this->assertEquals('Tenant 1 Lead', $leads->first()->title);
        $this->assertEquals($tenant1->id, $leads->first()->tenant_id);

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test that super admin can view leads from all tenants.
     */
    public function test_super_admin_can_view_all_tenant_leads()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create leads in both tenants
        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Create super admin
        $superAdminRole = Role::factory()->create([
            'permission_type' => 'all',
        ]);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null, // Super admin
            'view_permission' => 'global',
        ]);

        // Act as super admin without tenant context
        Auth::guard('user')->login($superAdmin);

        // Super admin should see all leads (bypassing tenant scope)
        $leads = Lead::withoutTenantScope()->get();

        $this->assertCount(2, $leads);

        // Cleanup
        Auth::guard('user')->logout();
    }

    /**
     * Test that bouncer prevents cross-tenant authorization.
     */
    public function test_bouncer_prevents_cross_tenant_authorization()
    {
        $bouncer = app('bouncer');

        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'custom',
            'permissions' => ['leads.view'],
        ]);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Create lead for tenant2
        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Act as user1 in tenant1 context
        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // Bouncer should verify that user cannot access tenant2's lead
        $this->assertFalse($bouncer->verifyTenantOwnership($lead2));

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test that user permissions are tenant-scoped.
     */
    public function test_user_permissions_are_tenant_scoped()
    {
        $bouncer = app('bouncer');

        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'custom',
            'permissions' => ['leads.create'],
        ]);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Act as user1
        Auth::guard('user')->login($user1);

        // User should have permission in correct tenant context
        setTenant($tenant1);
        $this->assertTrue($bouncer->hasPermission('leads.create'));

        // User should NOT have permission in different tenant context
        setTenant($tenant2);
        $this->assertFalse($bouncer->hasPermission('leads.create'));

        // User should NOT have permission without tenant context
        forgetTenant();
        $this->assertFalse($bouncer->hasPermission('leads.create'));

        // Cleanup
        Auth::guard('user')->logout();
    }
}
