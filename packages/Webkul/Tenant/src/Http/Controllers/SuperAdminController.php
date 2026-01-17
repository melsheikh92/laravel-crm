<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Tenant\Models\TenantProxy;
use Webkul\User\Models\UserProxy;

class SuperAdminController extends Controller
{
    /**
     * Display the super admin dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $stats = [
            'total_tenants' => TenantProxy::count(),
            'active_tenants' => TenantProxy::where('is_active', 1)->count(),
            'inactive_tenants' => TenantProxy::where('is_active', 0)->count(),
            'total_users' => UserProxy::count(),
        ];

        $recentTenants = TenantProxy::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('tenant::super-admin.dashboard', [
            'stats' => $stats,
            'recentTenants' => $recentTenants,
        ]);
    }

    /**
     * Display a listing of all tenants.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function tenants(Request $request)
    {
        $query = TenantProxy::query();

        // Search by name, domain, or subdomain
        if ($request->has('search') && ! empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('domain', 'like', "%{$searchTerm}%")
                  ->orWhere('subdomain', 'like', "%{$searchTerm}%");
            });
        }

        // Filter by status
        if ($request->has('status') && ! empty($request->status)) {
            if ($request->status === 'active') {
                $query->where('is_active', 1);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', 0);
            }
        }

        // Order by
        $orderBy = $request->get('order_by', 'created_at');
        $orderDir = $request->get('order_dir', 'desc');
        $query->orderBy($orderBy, $orderDir);

        $tenants = $query->paginate(20)->withQueryString();

        return view('tenant::super-admin.tenants.index', [
            'tenants' => $tenants,
            'filters' => [
                'search' => $request->search,
                'status' => $request->status,
                'order_by' => $orderBy,
                'order_dir' => $orderDir,
            ],
        ]);
    }

    /**
     * Display tenant details with usage statistics.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function showTenant($id)
    {
        $tenant = TenantProxy::findOrFail($id);

        $stats = [
            'users' => UserProxy::where('tenant_id', $id)->count(),
            'leads' => DB::table('leads')->where('tenant_id', $id)->count(),
            'contacts' => DB::table('persons')->where('tenant_id', $id)->count(),
            'organizations' => DB::table('organizations')->where('tenant_id', $id)->count(),
            'activities' => DB::table('activities')->where('tenant_id', $id)->count(),
        ];

        return view('tenant::super-admin.tenants.show', [
            'tenant' => $tenant,
            'stats' => $stats,
        ]);
    }

    /**
     * Activate a tenant.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function activateTenant($id)
    {
        $tenant = TenantProxy::findOrFail($id);
        $tenant->update(['is_active' => 1]);

        session()->flash('success', __('tenant::app.super-admin.tenant-activated'));

        return redirect()->back();
    }

    /**
     * Deactivate a tenant.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function deactivateTenant($id)
    {
        $tenant = TenantProxy::findOrFail($id);
        $tenant->update(['is_active' => 0]);

        session()->flash('success', __('tenant::app.super-admin.tenant-deactivated'));

        return redirect()->back();
    }
}
