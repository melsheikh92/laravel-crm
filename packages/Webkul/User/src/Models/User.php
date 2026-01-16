<?php

namespace Webkul\User\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Webkul\Tenant\Traits\BelongsToTenant;
use Webkul\User\Contracts\User as UserContract;

class User extends Authenticatable implements UserContract
{
    use BelongsToTenant, HasApiTokens, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'image',
        'password',
        'api_token',
        'role_id',
        'status',
        'view_permission',
        'whatsapp_phone_number_id',
        'whatsapp_access_token',
        'tenant_id',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'api_token',
        'remember_token',
    ];

    /**
     * Get image url for the product image.
     */
    public function image_url()
    {
        if (!$this->image) {
            return;
        }

        return Storage::url($this->image);
    }

    /**
     * Get image url for the product image.
     */
    public function getImageUrlAttribute()
    {
        return $this->image_url();
    }

    /**
     * @return array
     */
    public function toArray()
    {
        $array = parent::toArray();

        $array['image_url'] = $this->image_url;

        return $array;
    }

    /**
     * Get the role that owns the user.
     */
    public function role()
    {
        return $this->belongsTo(RoleProxy::modelClass());
    }

    /**
     * The groups that belong to the user.
     */
    public function groups()
    {
        return $this->belongsToMany(GroupProxy::modelClass(), 'user_groups');
    }

    /**
     * Checks if user has permission to perform certain action.
     *
     * @param  string  $permission
     * @return bool
     */
    public function hasPermission($permission)
    {
        // Super admin with 'all' permission type has all permissions
        if ($this->role->permission_type == 'all') {
            return true;
        }

        // Custom permission type with no permissions defined
        if ($this->role->permission_type == 'custom' && !$this->role->permissions) {
            return false;
        }

        // Check if permission exists in role's permissions array
        return in_array($permission, $this->role->permissions ?? []);
    }

    /**
     * Check if user has access to specific tenant.
     *
     * @param  int|null  $tenantId
     * @return bool
     */
    public function hasAccessToTenant($tenantId)
    {
        // Super admin can access any tenant
        if ($this->isSuperAdmin()) {
            return true;
        }

        // User can only access their own tenant
        return $this->tenant_id == $tenantId;
    }

    /**
     * Check if user belongs to current tenant context.
     *
     * @return bool
     */
    public function belongsToCurrentTenant()
    {
        // Super admin always belongs to current context
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Get current tenant from context
        $currentTenantId = tenantId();

        // No tenant context
        if (is_null($currentTenantId)) {
            return false;
        }

        // Check if user belongs to current tenant
        return $this->tenant_id == $currentTenantId;
    }

    /**
     * Check if user is a super admin.
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        return is_null($this->tenant_id);
    }
}
