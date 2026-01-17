<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Tenant as TenantFacade;
use App\Http\Controllers\Controller;
use Webkul\Tenant\Models\TenantSubscription;
use Webkul\Tenant\Models\Invoice;
use Webkul\Tenant\Models\PaymentMethod;

/**
 * Billing Controller
 *
 * Main billing dashboard controller.
 */
class BillingController extends Controller
{
    /**
     * Display billing dashboard.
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

        // Get current subscription
        $subscription = TenantSubscription::where('tenant_id', $tenant->id)
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();

        // Get recent invoices (last 5)
        $recentInvoices = Invoice::where('tenant_id', $tenant->id)
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Get payment methods
        $paymentMethods = PaymentMethod::where('tenant_id', $tenant->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate billing summary
        $totalPaid = Invoice::where('tenant_id', $tenant->id)
            ->paid()
            ->sum('total');

        $pendingAmount = Invoice::where('tenant_id', $tenant->id)
            ->pending()
            ->sum('total');

        return view('tenant::billing.dashboard.index', [
            'subscription' => $subscription,
            'recentInvoices' => $recentInvoices,
            'paymentMethods' => $paymentMethods,
            'totalPaid' => $totalPaid,
            'pendingAmount' => $pendingAmount,
        ]);
    }
}
