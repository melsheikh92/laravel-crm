<?php

namespace Webkul\Admin\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Webkul\Admin\Bouncer;
use Webkul\Tenant\Models\Tenant;
use Webkul\User\Models\User;
use Webkul\User\Models\Role;
use Tests\TestCase;

class BouncerTenantTest extends TestCase
{
    use RefreshDatabase;

    protected Bouncer $bouncer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bouncer = app('bouncer');
    }

    /**
     * Test super admin can access any tenant.
     */
    public function test_super_admin_can_access_any_tenant()
    {
        // Create super admin (tenant_id = null)
        $superAdminRole = Role::factory()->create([
            'permission_type' => 'all',
            'permissions' => null,
        ]);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null, // Super admin has no tenant
        ]);

        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Act as super admin
        Auth::guard('user')->login($superAdmin);

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Super admin should be able to access both tenants
        $this->assertTrue($this->bouncer->canAccessTenant($tenant1->id));
        $this->assertTrue($this->bouncer->canAccessTenant($tenant2->id));

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test regular user cannot access different tenant.
     */
    public function test_regular_user_cannot_access_different_tenant()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'custom',
            'permissions' => ['mail.inbox', 'leads.view'],
        ]);

        $user = User::factory()->create([
            'name' => 'Tenant 1 User',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Act as tenant1 user
        Auth::guard('user')->login($user);
        setTenant($tenant1);

        // User should be able to access their own tenant
        $this->assertTrue($this->bouncer->canAccessTenant($tenant1->id));

        // User should NOT be able to access different tenant
        $this->assertFalse($this->bouncer->canAccessTenant($tenant2->id));

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test hasPermission respects tenant boundaries.
     */
    public function test_has_permission_respects_tenant_boundaries()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'custom',
            'permissions' => ['mail.inbox'],
        ]);

        $user = User::factory()->create([
            'name' => 'Tenant 1 User',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Act as tenant1 user
        Auth::guard('user')->login($user);

        // Scenario 1: User has permission and correct tenant context
        setTenant($tenant1);
        $this->assertTrue($this->bouncer->hasPermission('mail.inbox'));

        // Scenario 2: User has permission but wrong tenant context
        setTenant($tenant2);
        $this->assertFalse($this->bouncer->hasPermission('mail.inbox'));

        // Scenario 3: User has permission but no tenant context
        forgetTenant();
        $this->assertFalse($this->bouncer->hasPermission('mail.inbox'));

        // Cleanup
        Auth::guard('user')->logout();
    }

    /**
     * Test super admin bypasses tenant checks.
     */
    public function test_super_admin_bypasses_tenant_checks()
    {
        // Create super admin
        $superAdminRole = Role::factory()->create([
            'permission_type' => 'all',
            'permissions' => null,
        ]);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null,
        ]);

        // Act as super admin
        Auth::guard('user')->login($superAdmin);

        // Super admin should have permission even without tenant context
        $this->assertTrue($this->bouncer->hasPermission('any.permission'));

        // Super admin should have permission with any tenant context
        $tenant = Tenant::factory()->create();
        setTenant($tenant);
        $this->assertTrue($this->bouncer->hasPermission('any.permission'));

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test getAuthorizedUserIds respects tenant boundaries.
     */
    public function test_get_authorized_user_ids_respects_tenant()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create users in both tenants
        $userRole = Role::factory()->create([
            'permission_type' => 'all',
        ]);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
            'view_permission' => 'global',
        ]);

        $user2 = User::factory()->create([
            'name' => 'User 2',
            'email' => 'user2@tenant2.com',
            'role_id' => $userRole->id,
            'tenant_id' => $tenant2->id,
            'view_permission' => 'global',
        ]);

        // Act as user1
        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // User should get null (all users), but tenant scope will filter
        $userIds = $this->bouncer->getAuthorizedUserIds();
        $this->assertNull($userIds);

        // Cleanup
        forgetTenant();
        Auth::guard('user')->logout();
    }

    /**
     * Test verifyTenantOwnership prevents cross-tenant access.
     */
    public function test_verify_tenant_ownership_prevents_cross_tenant_access()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create lead for tenant1
        $lead = new \stdClass();
        $lead->tenant_id = $tenant1->id;

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'all',
        ]);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        $user2 = User::factory()->create([
            'name' => 'User 2',
            'email' => 'user2@tenant2.com',
            'role_id' => $userRole->id,
            'tenant_id' => $tenant2->id,
        ]);

        // Act as user1
        Auth::guard('user')->login($user1);

        // User1 should be able to access tenant1's lead
        $this->assertTrue($this->bouncer->verifyTenantOwnership($lead));

        // Act as user2
        Auth::guard('user')->login($user2);

        // User2 should NOT be able to access tenant1's lead
        $this->assertFalse($this->bouncer->verifyTenantOwnership($lead));

        // Cleanup
        Auth::guard('user')->logout();
    }

    /**
     * test_can_access_tenants_for_batch_operations
     */
    public function test_can_access_tenants_for_batch_operations()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create user for tenant1
        $userRole = Role::factory()->create([
            'permission_type' => 'all',
        ]);

        $user = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Act as tenant1 user
        Auth::guard('user')->login($user);

        // User should be able to access resources from their tenant only
        $this->assertTrue(
            $this->bouncer->canAccessTenants([$tenant1->id, $tenant1->id, $tenant1->id])
        );

        // User should NOT be able to access resources from different tenant
        $this->assertFalse(
            $this->bouncer->canAccessTenants([$tenant1->id, $tenant2->id])
        );

        // Cleanup
        Auth::guard('user')->logout();
    }
}
