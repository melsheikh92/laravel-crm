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
 * Integration tests to verify API endpoints respect tenant boundaries.
 */
class TenantApiIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that API endpoint returns only tenant-specific data.
     */
    public function test_api_endpoint_returns_only_tenant_data()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create users in both tenants
        $userRole = Role::factory()->create(['permission_type' => 'all']);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        $user2 = User::factory()->create([
            'name' => 'User 2',
            'email' => 'user2@tenant2.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant2->id,
        ]);

        // Create leads in both tenants
        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Act as user1 with tenant1 context
        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // Try to access leads via API-like query
        $leads = Lead::all();

        $this->assertCount(1, $leads);
        $this->assertEquals('Tenant 1 Lead', $leads->first()->title);
        $this->assertEquals($tenant1->id, $leads->first()->tenant_id);

        // Try to find lead2 directly - should return null
        $notFound = Lead::find($lead2->id);
        $this->assertNull($notFound);

        // Cleanup
        Auth::guard('user')->logout();
        forgetTenant();
    }

    /**
     * Test that API create operations auto-assign tenant_id.
     */
    public function test_api_create_auto_assigns_tenant_id()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);

        $userRole = Role::factory()->create(['permission_type' => 'all']);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // Create a lead without explicitly setting tenant_id
        $lead = Lead::factory()->make([
            'title' => 'New Lead',
            'tenant_id' => null, // Not explicitly set
        ]);

        Lead::create($lead->toArray());

        // Verify lead was created with correct tenant_id
        $this->assertDatabaseHas('leads', [
            'title' => 'New Lead',
            'tenant_id' => $tenant1->id,
        ]);

        // Cleanup
        Auth::guard('user')->logout();
        forgetTenant();
    }

    /**
     * Test that API update operations cannot change tenant_id.
     */
    public function test_api_update_cannot_change_tenant_id()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead = Lead::factory()->create([
            'title' => 'Original Lead',
            'tenant_id' => $tenant1->id,
        ]);

        setTenant($tenant1);

        // Try to update lead with different tenant_id
        $lead->update([
            'title' => 'Updated Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Reload from database
        $lead->refresh();

        // Title should be updated
        $this->assertEquals('Updated Lead', $lead->title);

        // But tenant_id should remain unchanged (protected by scope)
        $this->assertEquals($tenant1->id, $lead->tenant_id);

        // Verify in database
        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'title' => 'Updated Lead',
            'tenant_id' => $tenant1->id,
        ]);

        forgetTenant();
    }

    /**
     * Test that API delete operations respect tenant boundaries.
     */
    public function test_api_delete_respects_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Should be able to delete lead1
        $found1 = Lead::find($lead1->id);
        $this->assertNotNull($found1);
        $found1->delete();

        $this->assertDatabaseMissing('leads', [
            'id' => $lead1->id,
        ]);

        // Should NOT be able to find lead2 to delete
        $found2 = Lead::find($lead2->id);
        $this->assertNull($found2);

        // Verify lead2 still exists in database
        $this->assertDatabaseHas('leads', [
            'id' => $lead2->id,
            'title' => 'Tenant 2 Lead',
        ]);

        forgetTenant();
    }

    /**
     * Test that super admin API access with bypass works correctly.
     */
    public function test_super_admin_api_with_bypass()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $superAdminRole = Role::factory()->create(['permission_type' => 'all']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@admin.com',
            'password' => bcrypt('password'),
            'role_id' => $superAdminRole->id,
            'tenant_id' => null, // Super admin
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

        // Super admin can access all leads by bypassing scope
        $allLeads = Lead::withoutTenantScope()->get();

        $this->assertCount(2, $allLeads);

        // Super admin can filter to specific tenant
        $tenant1Leads = Lead::withTenant($tenant1->id)->get();
        $this->assertCount(1, $tenant1Leads);
        $this->assertEquals('Tenant 1 Lead', $tenant1Leads->first()->title);

        $tenant2Leads = Lead::withTenant($tenant2->id)->get();
        $this->assertCount(1, $tenant2Leads);
        $this->assertEquals('Tenant 2 Lead', $tenant2Leads->first()->title);

        Auth::guard('user')->logout();
    }

    /**
     * Test that API endpoints respect tenant context in sessions.
     */
    public function test_api_respects_session_tenant_context()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $userRole = Role::factory()->create(['permission_type' => 'all']);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(5)->create([
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(3)->create([
            'tenant_id' => $tenant2->id,
        ]);

        Auth::guard('user')->login($user1);

        // Simulate session-based tenant context
        session(['tenant_id' => $tenant1->id]);

        // Query should use session tenant_id
        $leads = Lead::all();

        $this->assertCount(5, $leads);

        // Change session tenant context
        session(['tenant_id' => $tenant2->id]);

        // Query should now use tenant2
        $leads = Lead::all();

        $this->assertCount(3, $leads);

        // Cleanup
        session()->forget('tenant_id');
        Auth::guard('user')->logout();
    }

    /**
     * Test that cross-tenant relationships are blocked in API.
     */
    public function test_cross_tenant_relationships_blocked()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $person1 = Person::factory()->create([
            'name' => 'Contact 1',
            'tenant_id' => $tenant1->id,
        ]);

        $person2 = Person::factory()->create([
            'name' => 'Contact 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Should be able to attach contact from same tenant
        $lead1->persons()->attach($person1->id);
        $this->assertTrue($lead1->persons()->where('persons.id', $person1->id)->exists());

        // Should not be able to see contact from different tenant
        $contacts = Person::all();
        $this->assertCount(1, $contacts);
        $this->assertEquals('Contact 1', $contacts->first()->name);

        forgetTenant();
    }

    /**
     * Test that API search respects tenant boundaries.
     */
    public function test_api_search_respects_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->create([
            'title' => 'Important Deal',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->create([
            'title' => 'Important Deal',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Search should only return results from current tenant
        $results = Lead::where('title', 'like', '%Important%')->get();

        $this->assertCount(1, $results);
        $this->assertEquals($tenant1->id, $results->first()->tenant_id);

        forgetTenant();
    }

    /**
     * Test that bulk API operations respect tenant boundaries.
     */
    public function test_bulk_api_operations_respect_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(5)->create([
            'title' => 'Lead',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(5)->create([
            'title' => 'Lead',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Bulk update should only affect tenant1 leads
        $updated = Lead::where('title', 'Lead')->update(['title' => 'Updated']);

        $this->assertEquals(5, $updated);

        // Verify only tenant1 leads were updated
        $tenant1Updated = Lead::where('title', 'Updated')->get();
        $this->assertCount(5, $tenant1Updated);
        $tenant1Updated->each(function ($lead) use ($tenant1) {
            $this->assertEquals($tenant1->id, $lead->tenant_id);
        });

        // Verify tenant2 leads unchanged
        $tenant2Leads = Lead::withTenant($tenant2->id)->get();
        $this->assertCount(5, $tenant2Leads);
        $tenant2Leads->each(function ($lead) {
            $this->assertEquals('Lead', $lead->title);
        });

        forgetTenant();
    }

    /**
     * Test that API validation is tenant-scoped.
     */
    public function test_api_validation_is_tenant_scoped()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $userRole = Role::factory()->create(['permission_type' => 'all']);

        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant1->id,
        ]);

        // Create lead in tenant1
        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        setTenant($tenant1);

        // Should find lead in same tenant
        $found = Lead::find($lead1->id);
        $this->assertNotNull($found);

        // Create user with same email in tenant2 (should be allowed)
        setTenant($tenant2);

        $user2 = User::factory()->create([
            'name' => 'User 2',
            'email' => 'user1@tenant1.com', // Same email as user1
            'password' => bcrypt('password'),
            'role_id' => $userRole->id,
            'tenant_id' => $tenant2->id,
        ]);

        // Both users should exist (different tenants)
        $this->assertDatabaseHas('users', [
            'email' => 'user1@tenant1.com',
            'tenant_id' => $tenant1->id,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'user1@tenant1.com',
            'tenant_id' => $tenant2->id,
        ]);

        forgetTenant();
    }

    /**
     * Test that nested queries respect tenant boundaries.
     */
    public function test_nested_queries_respect_tenant_boundaries()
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

        setTenant($tenant1);

        // Query with relationship should respect tenant boundary
        $leads = Lead::whereHas('persons', function ($query) {
            $query->where('name', 'Contact 1');
        })->get();

        $this->assertCount(1, $leads);
        $this->assertEquals('Lead 1', $leads->first()->title);

        // Should not find lead2 (different tenant)
        $notFound = Lead::whereHas('persons', function ($query) {
            $query->where('name', 'Contact 2');
        })->get();

        $this->assertCount(0, $notFound);

        forgetTenant();
    }

    /**
     * Test that API resource counts respect tenant boundaries.
     */
    public function test_api_counts_respect_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(10)->create(['tenant_id' => $tenant1->id]);
        Lead::factory()->count(5)->create(['tenant_id' => $tenant2->id]);

        Activity::factory()->count(8)->create(['tenant_id' => $tenant1->id]);
        Activity::factory()->count(3)->create(['tenant_id' => $tenant2->id]);

        setTenant($tenant1);

        // Counts should only include tenant1 resources
        $leadCount = Lead::count();
        $activityCount = Activity::count();

        $this->assertEquals(10, $leadCount);
        $this->assertEquals(8, $activityCount);

        // Switch to tenant2
        setTenant($tenant2);

        $leadCount = Lead::count();
        $activityCount = Activity::count();

        $this->assertEquals(5, $leadCount);
        $this->assertEquals(3, $activityCount);

        forgetTenant();
    }
}
