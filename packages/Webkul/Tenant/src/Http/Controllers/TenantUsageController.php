<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Webkul\Tenant\Services\UsageTracker;

class TenantUsageController
{
    /**
     * Usage Tracker Service.
     *
     * @var \Webkul\Tenant\Services\UsageTracker
     */
    protected $usageTracker;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\UsageTracker  $usageTracker
     * @return void
     */
    public function __construct(protected UsageTracker $tracker)
    {
        $this->usageTracker = $tracker;
    }

    /**
     * Display the usage dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index(): View
    {
        $tenant = tenant();

        if (!$tenant) {
            abort(400, 'No tenant context found');
        }

        // Get or create usage record
        $usage = $this->usageTracker->getOrCreateUsage($tenant->id);

        // Get subscription and plan
        $subscription = $tenant->subscription;
        $plan = $subscription ? $subscription->plan : null;

        // Get limits from plan or defaults
        $limits = [
            'users' => $plan ? $plan->getLimit('users') : null,
            'contacts' => $plan ? $plan->getLimit('contacts') : null,
            'leads' => $plan ? $plan->getLimit('leads') : null,
            'storage' => $plan ? $plan->getLimit('storage') : null,
        ];

        // Calculate usage percentages
        $percentages = $this->usageTracker->getAllUsagePercentages($tenant->id, $limits);

        // Get usage statistics
        $stats = $this->usageTracker->getStatistics($tenant->id);

        return view('tenant::usage.index', [
            'usage' => $usage,
            'subscription' => $subscription,
            'plan' => $plan,
            'limits' => $limits,
            'percentages' => $percentages,
            'stats' => $stats,
        ]);
    }

    /**
     * Get usage data as JSON.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getData(): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.usage.no-tenant-context'),
            ], 400);
        }

        // Get or create usage record
        $usage = $this->usageTracker->getOrCreateUsage($tenant->id);

        // Get subscription and plan
        $subscription = $tenant->subscription;
        $plan = $subscription ? $subscription->plan : null;

        // Get limits from plan
        $limits = [
            'users' => $plan ? $plan->getLimit('users') : null,
            'contacts' => $plan ? $plan->getLimit('contacts') : null,
            'leads' => $plan ? $plan->getLimit('leads') : null,
            'storage' => $plan ? $plan->getLimit('storage') : null,
        ];

        // Calculate usage percentages
        $percentages = $this->usageTracker->getAllUsagePercentages($tenant->id, $limits);

        // Get usage statistics
        $stats = $this->usageTracker->getStatistics($tenant->id);

        return response()->json([
            'data' => [
                'usage' => [
                    'users' => $stats['users'],
                    'contacts' => $stats['contacts'],
                    'leads' => $stats['leads'],
                    'activities' => $stats['activities'],
                    'storage_mb' => $stats['storage_mb'],
                ],
                'limits' => $limits,
                'percentages' => $percentages,
                'plan' => $plan ? [
                    'name' => $plan->name,
                    'price' => $plan->getDisplayPrice(),
                    'billing_interval' => $plan->getBillingIntervalLabel(),
                ] : null,
                'subscription' => $subscription ? [
                    'status' => $subscription->status,
                    'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                    'ends_at' => $subscription->ends_at?->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    /**
     * Recalculate usage for current tenant.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function recalculate(): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.usage.no-tenant-context'),
            ], 400);
        }

        try {
            $this->usageTracker->recalculate($tenant->id);

            return response()->json([
                'message' => trans('tenant::app.usage.recalculate-success'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => trans('tenant::app.usage.recalculate-failed'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
