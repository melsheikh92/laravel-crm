# Tenant-Aware Authorization

This document explains how the multi-tenant authorization system works in the CRM.

## Overview

The authorization system has been enhanced to respect tenant boundaries, ensuring that:
- Regular users can only access resources within their tenant
- Super admins (users with `tenant_id = null`) can access all tenants
- All permission checks validate tenant context
- Cross-tenant access is prevented at the authorization layer

## Architecture

### 1. Bouncer Class

The `Webkul\Admin\Bouncer` class is the central authorization handler. It has been enhanced with tenant-aware methods:

#### hasPermission($permission)

Checks if the current user has a specific permission, **AND** validates tenant context:

```php
// Returns true only if:
// 1. User has the permission (based on role)
// 2. User belongs to current tenant context
// 3. OR user is a super admin
bouncer()->hasPermission('leads.view');
```

**Logic Flow:**
1. Check if user is authenticated
2. Check role-based permission
3. **NEW:** Call `checkTenantAccess()` to validate tenant boundary
4. Return true only if all checks pass

#### checkTenantAccess($user)

Protected method that validates tenant access:

```php
// Super admins (tenant_id = null) always have access
if ($user->isSuperAdmin()) {
    return true;
}

// Must have tenant context
$currentTenantId = tenantId();
if (is_null($currentTenantId)) {
    return false;
}

// User must belong to current tenant
return $user->tenant_id == $currentTenantId;
```

#### canAccessTenant($resourceTenantId)

Check if current user can access a specific tenant's resources:

```php
// Super admin can access any tenant
if ($user->isSuperAdmin()) {
    return true;
}

// Regular users can only access their own tenant
return $user->tenant_id == $resourceTenantId;
```

#### canAccessTenants(array $resourceTenantIds)

For batch operations (e.g., mass delete), verify all resources belong to user's tenant:

```php
// Super admin can access any tenants
if ($user->isSuperAdmin()) {
    return true;
}

// All resources must belong to user's tenant
foreach ($resourceTenantIds as $tenantId) {
    if ($tenantId != $user->tenant_id) {
        return false;
    }
}
return true;
```

#### verifyTenantOwnership($resource)

Verify that a resource belongs to the current user's tenant:

```php
// Super admin can access any resource
if ($user->isSuperAdmin()) {
    return true;
}

// Resources without tenant_id are global/system resources
if (! isset($resource->tenant_id)) {
    return true;
}

// Check tenant ownership
return $resource->tenant_id == $user->tenant_id;
```

### 2. User Model Enhancements

The `Webkul\User\Models\User` model has been enhanced with tenant-aware methods:

#### hasPermission($permission)

Enhanced to handle super admins with 'all' permission type:

```php
// Super admin with 'all' permission type
if ($this->role->permission_type == 'all') {
    return true;
}

// Custom permissions
if ($this->role->permission_type == 'custom' && !$this->role->permissions) {
    return false;
}

return in_array($permission, $this->role->permissions ?? []);
```

#### hasAccessToTenant($tenantId)

Check if user can access a specific tenant:

```php
// Super admin can access any tenant
if ($this->isSuperAdmin()) {
    return true;
}

// Regular users can only access their own
return $this->tenant_id == $tenantId;
```

#### belongsToCurrentTenant()

Check if user belongs to the current tenant context:

```php
// Super admin always belongs to current context
if ($this->isSuperAdmin()) {
    return true;
}

// Must have tenant context
$currentTenantId = tenantId();
if (is_null($currentTenantId)) {
    return false;
}

// Check tenant membership
return $this->tenant_id == $currentTenantId;
```

## Usage Examples

### In Controllers

```php
class LeadController extends Controller
{
    public function show($id)
    {
        $lead = $this->leadRepository->findOrFail($id);

        // Verify tenant ownership before proceeding
        if (! bouncer()->verifyTenantOwnership($lead)) {
            abort(403, 'You do not have permission to access this resource');
        }

        // Continue with normal logic...
        return view('admin::leads.show', compact('lead'));
    }

    public function massDestroy(MassDestroyRequest $request)
    {
        $leads = $this->leadRepository->findWhereIn('id', $request->input('indices'));

        // Verify all leads belong to user's tenant
        $tenantIds = $leads->pluck('tenant_id')->unique()->toArray();
        if (! bouncer()->canAccessTenants($tenantIds)) {
            abort(403, 'Cannot access resources from other tenants');
        }

        // Continue with deletion...
    }
}
```

### In Queries

The tenant scope (BelongsToTenant trait) automatically handles most cases:

```php
// Automatically scoped to current tenant
$leads = Lead::all(); // Only returns leads from current tenant

// To bypass (for super admin):
$leads = Lead::withoutTenantScope()->get(); // Returns all leads
```

### In Views

```php
@can('leads.update', $lead)
    <!-- Only shown if user has permission AND lead belongs to user's tenant -->
    <button>Edit Lead</button>
@elsecan('leads.view')
    <button>View Lead</button>
@else
    <p>Access Denied</p>
@endcan
```

## Security Considerations

### 1. Defense in Depth

The tenant boundary is enforced at multiple layers:
1. **Database Layer:** TenantScope automatically filters queries
2. **Authentication Layer:** TenantAwareUserProvider validates tenant on login
3. **Authorization Layer:** Bouncer validates tenant on permission checks
4. **Application Layer:** Controllers can verify ownership

### 2. Super Admin Privileges

Super admins have special access:
- `tenant_id = null` identifies super admins
- Can bypass tenant checks with `isSuperAdmin()`
- Can switch between tenants using SwitchTenant middleware
- Can access all tenants' data when using `withoutTenantScope()`

### 3. Tenant Context Validation

All authorization checks validate:
1. User is authenticated
2. User has the required permission (role-based)
3. User belongs to current tenant context
4. Resource belongs to user's tenant (if applicable)

## Testing

### Unit Tests

See `packages/Webkul/Admin/tests/Unit/BouncerTenantTest.php` for comprehensive unit tests covering:
- Super admin access to any tenant
- Regular user restricted to their tenant
- Permission checks with tenant context
- Batch operation tenant validation

### Integration Tests

See `packages/Webkul/Admin/tests/Integration/TenantAuthorizationTest.php` for integration tests covering:
- Cross-tenant data isolation
- Super admin multi-tenant access
- Bouncer ownership verification
- Tenant-scoped permissions

## Migration Guide

If you're upgrading from a previous version without tenant-aware authorization:

### 1. No Changes Required

The authorization system is backward compatible:
- Existing permission checks continue to work
- Tenant checks are automatically added
- Super admins are identified by `tenant_id = null`

### 2. Optional: Add Ownership Checks

For enhanced security, you can add explicit ownership checks in controllers:

```php
// Before (existing code):
public function update($id)
{
    $lead = $this->repository->findOrFail($id);
    // ... update logic
}

// After (with explicit ownership check):
public function update($id)
{
    $lead = $this->repository->findOrFail($id);

    // Add this line for explicit tenant verification
    if (! bouncer()->verifyTenantOwnership($lead)) {
        abort(403, 'Unauthorized access');
    }

    // ... update logic
}
```

### 3. Handle Mass Operations

For batch operations, verify all resources:

```php
public function massUpdate(MassUpdateRequest $request)
{
    $leads = $this->repository->findWhereIn('id', $request->indices);

    // Verify tenant ownership
    $tenantIds = $leads->pluck('tenant_id')->unique()->toArray();
    if (! bouncer()->canAccessTenants($tenantIds)) {
        abort(403, 'Cannot access resources from other tenants');
    }

    // ... mass update logic
}
```

## Troubleshooting

### "This action crosses tenant boundaries"

**Cause:** User is trying to access a resource from a different tenant.

**Solution:**
1. Verify the user belongs to the correct tenant
2. Check the resource's `tenant_id` matches user's `tenant_id`
3. For super admins, use `withoutTenantScope()` if cross-tenant access is needed

### Permission Checks Returning False

**Cause:** User may not have tenant context set.

**Solution:**
1. Ensure tenant middleware is running
2. Check that `tenantId()` returns a value
3. Verify user's `tenant_id` matches current tenant context

### Super Admin Cannot Access Resources

**Cause:** Super admin's `tenant_id` might not be `null`.

**Solution:**
1. Verify super admin has `tenant_id = null` in database
2. Check that `isSuperAdmin()` returns `true`
3. Ensure tenant context is properly set for the request

## Best Practices

1. **Always use bouncer() for authorization checks**
   - Don't bypass the bouncer
   - Let it handle tenant validation automatically

2. **Use verifyTenantOwnership() for sensitive operations**
   - Update, delete, and mass operations should verify ownership
   - Adds an extra layer of security

3. **Test with multiple tenants**
   - Verify isolation between tenants
   - Test super admin access
   - Check edge cases (null tenant, missing context)

4. **Log cross-tenant access attempts**
   - Monitor for potential security issues
   - Track super admin tenant switches
   - Audit unauthorized access attempts

## Related Documentation

- [Multi-Tenancy Overview](./MULTI_TENANCY.md)
- [Tenant Middleware](./MIDDLEWARE.md)
- [Tenant Scoping](./SCOPING.md)
- [Super Admin Guide](./SUPER_ADMIN.md)
