<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use App\Http\Controllers\Controller;

/**
 * Payment Method Controller
 *
 * Manages payment methods for tenants.
 * Will be fully implemented in subtask 7.4.
 */
class PaymentMethodController extends Controller
{
    /**
     * Display payment methods.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        // Implementation in subtask 7.4
        return view('billing::payment-methods.index');
    }

    /**
     * Store a new payment method.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // Implementation in subtask 7.4
        return response()->json(['message' => 'Payment method added']);
    }

    /**
     * Delete a payment method.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        // Implementation in subtask 7.4
        return response()->json(['message' => 'Payment method deleted']);
    }

    /**
     * Set a payment method as default.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function setDefault(Request $request, int $id): JsonResponse
    {
        // Implementation in subtask 7.4
        return response()->json(['message' => 'Default payment method updated']);
    }
}
