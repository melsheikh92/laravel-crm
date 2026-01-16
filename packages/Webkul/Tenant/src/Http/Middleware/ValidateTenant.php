<?php

namespace Webkul\Tenant\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidateTenant
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip validation if no user is authenticated
        if (! auth()->guard('user')->check()) {
            return $next($request);
        }

        $user = auth()->guard('user')->user();
        $tenant = app('tenant');

        // Allow super admin (tenant_id = null) to access without tenant context
        if ($user->tenant_id === null) {
            return $next($request);
        }

        // If we have a tenant context, validate user belongs to it
        if ($tenant && $user->tenant_id != $tenant->id) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'You do not have permission to access this tenant.',
            ], 403);
        }

        // If no tenant context but user belongs to a tenant, deny access
        if (!$tenant && $user->tenant_id !== null) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Tenant context is required for this request.',
            ], 403);
        }

        return $next($request);
    }
}
