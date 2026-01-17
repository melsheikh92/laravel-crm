<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Tenant\Models\TenantProxy;
use Webkul\Tenant\Models\SubscriptionPlanProxy;
use Webkul\Tenant\Models\TenantSubscriptionProxy;
use Webkul\Tenant\Services\TenantProvisioner;
use Webkul\User\Models\UserProxy;

class SuperAdminController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected TenantProvisioner $provisioner
    ) {}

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

    /**
     * Show the form for creating a new tenant.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $plans = SubscriptionPlanProxy::where('is_active', 1)
            ->orderBy('sort_order')
            ->get();

        return view('tenant::super-admin.tenants.create', compact('plans'));
    }

    /**
     * Store a newly created tenant in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'subdomain' => 'required|string|max:63|unique:tenants,subdomain',
            'domain' => 'nullable|string|max:255|unique:tenants,domain',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:6|confirmed',
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        try {
            $plan = SubscriptionPlanProxy::findOrFail($request->plan_id);

            $tenantData = [
                'name' => $request->name,
                'subdomain' => $request->subdomain,
                'domain' => $request->domain,
                'is_active' => true,
            ];

            $adminData = [
                'email' => $request->email,
                'password' => $request->password,
                'name' => $request->admin_name ?? $request->name,
            ];

            $tenant = $this->provisioner->provision($tenantData, $adminData, $plan);

            session()->flash('success', __('tenant::app.super-admin.tenants.create-success'));

            return redirect()->route('admin.super-admin.tenants.show', $tenant->id);
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Show the form for editing the specified tenant.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $tenant = TenantProxy::findOrFail($id);

        return view('tenant::super-admin.tenants.edit', compact('tenant'));
    }

    /**
     * Update the specified tenant in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $tenant = TenantProxy::findOrFail($id);

        $this->validate($request, [
            'name' => 'required|string|max:255',
            'domain' => 'nullable|string|max:255|unique:tenants,domain,' . $id,
            'subdomain' => 'required|string|max:63|unique:tenants,subdomain,' . $id,
            'is_active' => 'boolean',
        ]);

        $tenant->update([
            'name' => $request->name,
            'domain' => $request->domain,
            'subdomain' => $request->subdomain,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]);

        session()->flash('success', __('tenant::app.super-admin.tenants.update-success'));

        return redirect()->route('admin.super-admin.tenants.show', $tenant->id);
    }

    /**
     * Remove the specified tenant from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $tenant = TenantProxy::findOrFail($id);

        try {
            $this->provisioner->deprovision($tenant);

            session()->flash('success', __('tenant::app.super-admin.tenants.delete-success'));

            return redirect()->route('admin.super-admin.tenants.index');
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());

            return redirect()->back();
        }
    }

    /**
     * Show the form for editing tenant subscription.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function editSubscription($id)
    {
        $tenant = TenantProxy::findOrFail($id);
        $subscription = $tenant->subscription;
        $plans = SubscriptionPlanProxy::where('is_active', 1)
            ->orderBy('sort_order')
            ->get();

        return view('tenant::super-admin.tenants.subscription', compact('tenant', 'subscription', 'plans'));
    }

    /**
     * Update tenant subscription.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateSubscription(Request $request, $id)
    {
        $tenant = TenantProxy::findOrFail($id);
        $subscription = $tenant->subscription;

        $this->validate($request, [
            'plan_id' => 'required|exists:subscription_plans,id',
            'status' => 'required|in:active,trial,cancelled,expired,past_due',
        ]);

        if (!$subscription) {
            $subscription = TenantSubscriptionProxy::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $request->plan_id,
                'starts_at' => now(),
                'status' => $request->status,
                'trial_ends_at' => $request->status === 'trial' ? now()->addDays(14) : null,
            ]);
        } else {
            $subscription->update([
                'plan_id' => $request->plan_id,
                'status' => $request->status,
                'trial_ends_at' => $request->status === 'trial' && !$subscription->trial_ends_at
                    ? now()->addDays(14)
                    : $subscription->trial_ends_at,
            ]);
        }

        session()->flash('success', __('tenant::app.super-admin.tenants.subscription-update-success'));

        return redirect()->route('admin.super-admin.tenants.show', $tenant->id);
    }
}
