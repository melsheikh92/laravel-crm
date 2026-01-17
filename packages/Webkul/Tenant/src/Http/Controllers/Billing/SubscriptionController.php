<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Tenant as TenantFacade;
use App\Http\Controllers\Controller;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\SubscriptionPlan;
use Webkul\Tenant\Services\BillingService;

/**
 * Subscription Controller
 *
 * Manages subscription operations for tenants.
 */
class SubscriptionController extends Controller
{
    /**
     * Billing service instance.
     *
     * @var \Webkul\Tenant\Services\BillingService
     */
    protected BillingService $billingService;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\BillingService  $billingService
     * @return void
     */
    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    /**
     * Display subscription details.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $tenant = TenantFacade::get();

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        $subscription = TenantSubscription::where('tenant_id', $tenant->id)
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();

        return view('tenant::billing.subscription.index', [
            'subscription' => $subscription,
        ]);
    }

    /**
     * Display available plans for upgrade/downgrade.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function plans(Request $request): View
    {
        $tenant = TenantFacade::get();

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        $currentSubscription = TenantSubscription::where('tenant_id', $tenant->id)
            ->with('plan')
            ->active()
            ->first();

        // Get all active plans
        $plans = SubscriptionPlan::active()
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        return view('tenant::billing.subscription.plans', [
            'currentSubscription' => $currentSubscription,
            'plans' => $plans,
        ]);
    }

    /**
     * Upgrade subscription to a higher plan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upgrade(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.subscription-not-found'),
            ], 404);
        }

        try {
            $subscription = $this->billingService->updateSubscription(
                $tenant->id,
                $request->plan_id
            );

            return response()->json([
                'message' => __('tenant::app.billing.subscription.upgrade-success'),
                'subscription' => $subscription,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Downgrade subscription to a lower plan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function downgrade(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.subscription-not-found'),
            ], 404);
        }

        try {
            $subscription = $this->billingService->updateSubscription(
                $tenant->id,
                $request->plan_id
            );

            return response()->json([
                'message' => __('tenant::app.billing.subscription.downgrade-success'),
                'subscription' => $subscription,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel subscription.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancel(Request $request): JsonResponse
    {
        $request->validate([
            'at_period_end' => 'boolean',
        ]);

        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.subscription-not-found'),
            ], 404);
        }

        try {
            $subscription = $this->billingService->cancelSubscription(
                $tenant->id,
                $request->input('at_period_end', true)
            );

            return response()->json([
                'message' => __('tenant::app.billing.subscription.cancel-success'),
                'subscription' => $subscription,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resume cancelled subscription.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resume(Request $request): JsonResponse
    {
        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.subscription-not-found'),
            ], 404);
        }

        try {
            $subscription = $this->billingService->resumeSubscription($tenant->id);

            return response()->json([
                'message' => __('tenant::app.billing.subscription.resume-success'),
                'subscription' => $subscription,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
