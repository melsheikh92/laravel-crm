<?php

namespace Webkul\Tenant\Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Config;
use Webkul\Activity\Models\Activity;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Email\Models\Email;
use Webkul\Lead\Models\Lead;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\Tenant\Models\Tenant;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Tests\TestCase;

/**
 * Integration tests to verify complete data isolation between tenants.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure tenant identification is enabled for tests
        Config::set('tenant.identification_strategy', 'subdomain');
    }

    /**
     * Test that users are isolated to their tenant.
     */
    public function test_users_isolated_to_tenant()
    {
        // Create two tenants
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create users in both tenants
        $user1 = User::factory()->create([
            'name' => 'User 1',
            'email' => 'user1@tenant1.com',
            'tenant_id' => $tenant1->id,
        ]);

        $user2 = User::factory()->create([
            'name' => 'User 2',
            'email' => 'user2@tenant2.com',
            'tenant_id' => $tenant2->id,
        ]);

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Query should only return tenant1 users
        $users = User::all();

        $this->assertCount(1, $users);
        $this->assertEquals('User 1', $users->first()->name);
        $this->assertEquals($tenant1->id, $users->first()->tenant_id);

        // Switch to tenant2
        setTenant($tenant2);

        $users = User::all();

        $this->assertCount(1, $users);
        $this->assertEquals('User 2', $users->first()->name);
        $this->assertEquals($tenant2->id, $users->first()->tenant_id);

        // Cleanup
        forgetTenant();
    }

    /**
     * Test that leads are isolated to their tenant.
     */
    public function test_leads_isolated_to_tenant()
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

        // Set tenant context to tenant1
        setTenant($tenant1);

        $leads = Lead::all();

        $this->assertCount(1, $leads);
        $this->assertEquals('Tenant 1 Lead', $leads->first()->title);
        $this->assertEquals($tenant1->id, $leads->first()->tenant_id);

        // Cleanup
        forgetTenant();
    }

    /**
     * Test that contacts (persons) are isolated to their tenant.
     */
    public function test_contacts_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Person::factory()->create([
            'name' => 'Contact 1',
            'emails' => ['contact1@tenant1.com'],
            'tenant_id' => $tenant1->id,
        ]);

        Person::factory()->create([
            'name' => 'Contact 2',
            'emails' => ['contact2@tenant2.com'],
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $contacts = Person::all();

        $this->assertCount(1, $contacts);
        $this->assertEquals('Contact 1', $contacts->first()->name);

        forgetTenant();
    }

    /**
     * Test that organizations are isolated to their tenant.
     */
    public function test_organizations_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Organization::factory()->create([
            'name' => 'Organization 1',
            'tenant_id' => $tenant1->id,
        ]);

        Organization::factory()->create([
            'name' => 'Organization 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $organizations = Organization::all();

        $this->assertCount(1, $organizations);
        $this->assertEquals('Organization 1', $organizations->first()->name);

        forgetTenant();
    }

    /**
     * Test that activities are isolated to their tenant.
     */
    public function test_activities_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Activity::factory()->create([
            'title' => 'Activity 1',
            'tenant_id' => $tenant1->id,
        ]);

        Activity::factory()->create([
            'title' => 'Activity 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $activities = Activity::all();

        $this->assertCount(1, $activities);
        $this->assertEquals('Activity 1', $activities->first()->title);

        forgetTenant();
    }

    /**
     * Test that emails are isolated to their tenant.
     */
    public function test_emails_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Email::factory()->create([
            'subject' => 'Email 1',
            'tenant_id' => $tenant1->id,
        ]);

        Email::factory()->create([
            'subject' => 'Email 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $emails = Email::all();

        $this->assertCount(1, $emails);
        $this->assertEquals('Email 1', $emails->first()->subject);

        forgetTenant();
    }

    /**
     * Test that products are isolated to their tenant.
     */
    public function test_products_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Product::factory()->create([
            'name' => 'Product 1',
            'tenant_id' => $tenant1->id,
        ]);

        Product::factory()->create([
            'name' => 'Product 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $products = Product::all();

        $this->assertCount(1, $products);
        $this->assertEquals('Product 1', $products->first()->name);

        forgetTenant();
    }

    /**
     * Test that quotes are isolated to their tenant.
     */
    public function test_quotes_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Quote::factory()->create([
            'subject' => 'Quote 1',
            'tenant_id' => $tenant1->id,
        ]);

        Quote::factory()->create([
            'subject' => 'Quote 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $quotes = Quote::all();

        $this->assertCount(1, $quotes);
        $this->assertEquals('Quote 1', $quotes->first()->subject);

        forgetTenant();
    }

    /**
     * Test that roles are isolated to their tenant.
     */
    public function test_roles_isolated_to_tenant()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Role::factory()->create([
            'name' => 'Role 1',
            'tenant_id' => $tenant1->id,
        ]);

        Role::factory()->create([
            'name' => 'Role 2',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        $roles = Role::all();

        $this->assertCount(1, $roles);
        $this->assertEquals('Role 1', $roles->first()->name);

        forgetTenant();
    }

    /**
     * Test that cross-tenant direct access is blocked.
     */
    public function test_cross_tenant_direct_access_blocked()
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

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Should find lead1
        $found = Lead::find($lead1->id);
        $this->assertNotNull($found);
        $this->assertEquals('Tenant 1 Lead', $found->title);

        // Should NOT find lead2 (different tenant)
        $notFound = Lead::find($lead2->id);
        $this->assertNull($notFound);

        forgetTenant();
    }

    /**
     * Test that super admin can access all tenant data when bypassing scope.
     */
    public function test_super_admin_can_access_all_tenants_with_bypass()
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

        // Super admin (no tenant context)
        // Should see all leads when bypassing scope
        $leads = Lead::withoutTenantScope()->get();

        $this->assertCount(2, $leads);
        $this->assertTrue($leads->contains('title', 'Tenant 1 Lead'));
        $this->assertTrue($leads->contains('title', 'Tenant 2 Lead'));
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

        // Super admin can filter to specific tenant
        $tenant1Leads = Lead::withTenant($tenant1->id)->get();

        $this->assertCount(1, $tenant1Leads);
        $this->assertEquals('Tenant 1 Lead', $tenant1Leads->first()->title);

        $tenant2Leads = Lead::withTenant($tenant2->id)->get();

        $this->assertCount(1, $tenant2Leads);
        $this->assertEquals('Tenant 2 Lead', $tenant2Leads->first()->title);
    }

    /**
     * Test that withoutTenantContext removes scope.
     */
    public function test_without_tenant_scope_removes_isolation()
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

        // With tenant context
        setTenant($tenant1);
        $scopedLeads = Lead::all();
        $this->assertCount(1, $scopedLeads);

        // Without tenant scope
        $unscopedLeads = Lead::withoutTenantScope()->get();
        $this->assertCount(2, $unscopedLeads);

        forgetTenant();
    }

    /**
     * Test that relationships respect tenant boundaries.
     */
    public function test_relationships_respect_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        // Create lead with contact in tenant1
        $lead1 = Lead::factory()->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $person1 = Person::factory()->create([
            'name' => 'Contact 1',
            'tenant_id' => $tenant1->id,
        ]);

        $lead1->persons()->attach($person1->id);

        // Create lead with contact in tenant2
        $lead2 = Lead::factory()->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        $person2 = Person::factory()->create([
            'name' => 'Contact 2',
            'tenant_id' => $tenant2->id,
        ]);

        $lead2->persons()->attach($person2->id);

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Reload lead1 with relationships
        $lead1 = Lead::find($lead1->id);

        // Should be able to access related persons from same tenant
        $persons = $lead1->persons;
        $this->assertCount(1, $persons);
        $this->assertEquals('Contact 1', $persons->first()->name);

        // Lead from tenant2 should not be accessible
        $lead2 = Lead::find($lead2->id);
        $this->assertNull($lead2);

        forgetTenant();
    }

    /**
     * Test that count queries respect tenant boundaries.
     */
    public function test_count_queries_respect_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(5)->create([
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(3)->create([
            'tenant_id' => $tenant2->id,
        ]);

        // Count with tenant1 context
        setTenant($tenant1);
        $count1 = Lead::count();
        $this->assertEquals(5, $count1);

        // Count with tenant2 context
        setTenant($tenant2);
        $count2 = Lead::count();
        $this->assertEquals(3, $count2);

        // Count without scope
        $totalCount = Lead::withoutTenantScope()->count();
        $this->assertEquals(8, $totalCount);

        forgetTenant();
    }

    /**
     * Test that where clauses respect tenant boundaries.
     */
    public function test_where_clauses_respect_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->create([
            'title' => 'Hot Lead Tenant 1',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->create([
            'title' => 'Hot Lead Tenant 2',
            'tenant_id' => $tenant2->id,
        ]);

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Should only find leads from tenant1
        $leads = Lead::where('title', 'like', '%Hot%')->get();

        $this->assertCount(1, $leads);
        $this->assertEquals('Hot Lead Tenant 1', $leads->first()->title);

        forgetTenant();
    }

    /**
     * Test that multiple tenants can have same-named resources.
     */
    public function test_multiple_tenants_can_have_same_named_resources()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $lead1 = Lead::factory()->create([
            'title' => 'Important Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $lead2 = Lead::factory()->create([
            'title' => 'Important Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // Both leads should exist in database
        $this->assertDatabaseHas('leads', [
            'title' => 'Important Lead',
            'tenant_id' => $tenant1->id,
        ]);

        $this->assertDatabaseHas('leads', [
            'title' => 'Important Lead',
            'tenant_id' => $tenant2->id,
        ]);

        // But queries should be scoped
        setTenant($tenant1);
        $leads = Lead::where('title', 'Important Lead')->get();
        $this->assertCount(1, $leads);
        $this->assertEquals($tenant1->id, $leads->first()->tenant_id);

        setTenant($tenant2);
        $leads = Lead::where('title', 'Important Lead')->get();
        $this->assertCount(1, $leads);
        $this->assertEquals($tenant2->id, $leads->first()->tenant_id);

        forgetTenant();
    }

    /**
     * Test that authenticated user queries respect tenant boundaries.
     */
    public function test_authenticated_user_queries_respect_boundaries()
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
        Lead::factory()->count(5)->create([
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(3)->create([
            'tenant_id' => $tenant2->id,
        ]);

        // Authenticate as user1 with tenant1 context
        Auth::guard('user')->login($user1);
        setTenant($tenant1);

        // User1 should only see tenant1 leads
        $leads = Lead::all();
        $this->assertCount(5, $leads);

        // Cleanup
        Auth::guard('user')->logout();
        forgetTenant();
    }

    /**
     * Test that tenant isolation persists through pagination.
     */
    public function test_tenant_isolation_persists_through_pagination()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(15)->create([
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(10)->create([
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Paginate leads
        $page1 = Lead::paginate(10);
        $this->assertCount(10, $page1->items());
        $this->assertEquals(15, $page1->total());

        $page2 = Lead::paginate(10, ['*'], 'page', 2);
        $this->assertCount(5, $page2->items());
        $this->assertEquals(15, $page2->total());

        forgetTenant();
    }

    /**
     * Test that soft deletes respect tenant boundaries.
     */
    public function test_soft_deletes_respect_tenant_boundaries()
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

        // Soft delete lead1
        $lead1->delete();

        // Set tenant context to tenant1
        setTenant($tenant1);

        // Should not find lead1 (deleted)
        $activeLeads = Lead::all();
        $this->assertCount(0, $activeLeads);

        // Should find lead1 with trashed
        $allLeads = Lead::withTrashed()->get();
        $this->assertCount(1, $allLeads);
        $this->assertEquals('Tenant 1 Lead', $allLeads->first()->title);

        forgetTenant();
    }

    /**
     * Test that bulk operations respect tenant boundaries.
     */
    public function test_bulk_operations_respect_tenant_boundaries()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        Lead::factory()->count(5)->create([
            'title' => 'Tenant 1 Lead',
            'tenant_id' => $tenant1->id,
        ]);

        Lead::factory()->count(5)->create([
            'title' => 'Tenant 2 Lead',
            'tenant_id' => $tenant2->id,
        ]);

        setTenant($tenant1);

        // Bulk update should only affect tenant1 leads
        $updated = Lead::where('title', 'Tenant 1 Lead')->update([
            'title' => 'Updated Lead',
        ]);

        $this->assertEquals(5, $updated);

        // Verify only tenant1 leads were updated
        $tenant1Leads = Lead::withTenant($tenant1->id)->get();
        $tenant1Leads->each(function ($lead) {
            $this->assertEquals('Updated Lead', $lead->title);
        });

        $tenant2Leads = Lead::withTenant($tenant2->id)->get();
        $tenant2Leads->each(function ($lead) {
            $this->assertEquals('Tenant 2 Lead', $lead->title);
        });

        forgetTenant();
    }
}
