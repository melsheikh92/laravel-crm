<?php

namespace Webkul\Admin;

use Webkul\User\Repositories\UserRepository;

class Bouncer
{
    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @return bool
     */
    public function hasPermission($permission)
    {
        if (! auth()->guard('user')->check()) {
            return false;
        }

        $user = auth()->guard('user')->user();

        // Check permission using role-based access control
        if ($user->role->permission_type == 'all') {
            return $this->checkTenantAccess($user);
        } else {
            if (! $user->hasPermission($permission)) {
                return false;
            }
        }

        // Ensure tenant boundary is respected
        return $this->checkTenantAccess($user);
    }

    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @return void
     */
    public static function allow($permission)
    {
        if (! auth()->guard('user')->check()) {
            abort(401, 'This action is unauthorized');
        }

        $user = auth()->guard('user')->user();

        if (! $user->hasPermission($permission)) {
            abort(401, 'This action is unauthorized');
        }

        // Check tenant boundary
        if (! app('bouncer')->checkTenantAccess($user)) {
            abort(403, 'This action crosses tenant boundaries');
        }
    }

    /**
     * Check if user has access to current tenant context
     *
     * @param  \Webkul\User\Contracts\User  $user
     * @return bool
     */
    protected function checkTenantAccess($user)
    {
        // Super admin (tenant_id = null) can access all tenants
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Get current tenant from context
        $currentTenantId = tenantId();

        // If no tenant context and user is not super admin, deny access
        if (is_null($currentTenantId)) {
            return false;
        }

        // User must belong to current tenant
        return $user->tenant_id == $currentTenantId;
    }

    /**
     * This function will return user ids of current user's groups
     *
     * @return array|null
     */
    public function getAuthorizedUserIds()
    {
        $user = auth()->guard('user')->user();

        // Super admins with global view permission can see all users across tenants
        if ($user->isSuperAdmin() && $user->view_permission == 'global') {
            return null;
        }

        // Non-super-admin users can only see users in their tenant
        if (! $user->isSuperAdmin() && $user->view_permission == 'global') {
            // Return null to get all users, but tenant scope will handle filtering
            return null;
        }

        if ($user->view_permission == 'group') {
            return app(UserRepository::class)->getCurrentUserGroupsUserIds();
        } else {
            return [$user->id];
        }
    }

    /**
     * Check if user can access specific tenant resource
     *
     * @param  int  $resourceTenantId
     * @return bool
     */
    public function canAccessTenant($resourceTenantId)
    {
        if (! auth()->guard('user')->check()) {
            return false;
        }

        $user = auth()->guard('user')->user();

        // Super admin can access any tenant
        if ($user->isSuperAdmin()) {
            return true;
        }

        // User can only access resources in their tenant
        return $user->tenant_id == $resourceTenantId;
    }

    /**
     * Check if user can access multiple resources (for batch operations)
     *
     * @param  array  $resourceTenantIds
     * @return bool
     */
    public function canAccessTenants(array $resourceTenantIds)
    {
        if (! auth()->guard('user')->check()) {
            return false;
        }

        $user = auth()->guard('user')->user();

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
    }

    /**
     * Verify tenant ownership for cross-tenant access prevention
     *
     * @param  mixed  $resource
     * @return bool
     */
    public function verifyTenantOwnership($resource)
    {
        if (! auth()->guard('user')->check()) {
            return false;
        }

        $user = auth()->guard('user')->user();

        // Super admin can access any resource
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Resource must have tenant_id attribute
        if (! isset($resource->tenant_id)) {
            // Resources without tenant_id are considered global/system resources
            // and should be accessible to all users within their tenant context
            return true;
        }

        // Check if resource belongs to user's tenant
        return $resource->tenant_id == $user->tenant_id;
    }
}
