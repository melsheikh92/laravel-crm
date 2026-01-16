<?php

namespace Webkul\Tenant\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Str;

class TenantAwareUserProvider extends EloquentUserProvider
{
    /**
     * Retrieve a user by the given credentials.
     *
     * @param  array  $credentials
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function retrieveByCredentials(array $credentials)
    {
        if (empty($credentials) ||
           (count($credentials) === 1 &&
            array_key_exists('password', $credentials))) {
            return;
        }

        // Get the current tenant from TenantManager
        $tenant = app('tenant');

        // If we have a tenant context, add tenant_id to the query
        if ($tenant) {
            $credentials['tenant_id'] = $tenant->id;
        }

        // First we will add each credential element to the query as a where clause.
        // Then we can execute the query and, if we found a user, return it in a
        // Eloquent User "model" that will be utilized by the Guard instances.
        $query = $this->newModelQuery();

        foreach ($credentials as $key => $value) {
            if ($key !== 'password') {
                $query->where($key, $value);
            }
        }

        return $query->first();
    }

    /**
     * Validate a user against the given credentials.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @return bool
     */
    public function validateCredentials($user, array $credentials)
    {
        $plain = $credentials['password'];

        // Additional check: ensure user belongs to current tenant
        $tenant = app('tenant');

        if ($tenant && $user->tenant_id != $tenant->id) {
            return false;
        }

        return $this->hasher->check($plain, $user->getAuthPassword());
    }
}
