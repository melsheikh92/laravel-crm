<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Controllers\Controller;

/**
 * Billing Controller
 *
 * Main billing dashboard controller.
 * Will be fully implemented in subtask 7.4.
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
        // Implementation in subtask 7.4
        // Will display:
        // - Current subscription plan
        // - Usage statistics
        // - Recent invoices
        // - Payment methods
        // - Billing summary

        return view('billing::dashboard');
    }
}
