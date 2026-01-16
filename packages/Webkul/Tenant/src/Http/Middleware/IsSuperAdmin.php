<?php

namespace Webkul\Tenant\Http\Middleware;

use Closure;

class IsSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! auth()->check()) {
            return redirect()->route('admin.session.create');
        }

        if (! auth()->user()->isSuperAdmin()) {
            abort(403, 'This action is unauthorized.');
        }

        return $next($request);
    }
}
