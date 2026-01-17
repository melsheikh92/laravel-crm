<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Tenant as TenantFacade;
use App\Http\Controllers\Controller;
use Webkul\Tenant\Models\PaymentMethod;
use Webkul\Tenant\Services\PaymentGatewayManager;

/**
 * Payment Method Controller
 *
 * Manages payment methods for tenants.
 */
class PaymentMethodController extends Controller
{
    /**
     * Payment gateway manager instance.
     *
     * @var \Webkul\Tenant\Services\PaymentGatewayManager
     */
    protected PaymentGatewayManager $gatewayManager;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\PaymentGatewayManager  $gatewayManager
     * @return void
     */
    public function __construct(PaymentGatewayManager $gatewayManager)
    {
        $this->gatewayManager = $gatewayManager;
    }

    /**
     * Display payment methods.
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

        $paymentMethods = PaymentMethod::where('tenant_id', $tenant->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('tenant::billing.payment-methods.index', [
            'paymentMethods' => $paymentMethods,
        ]);
    }

    /**
     * Store a new payment method.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'gateway_type' => 'required|in:stripe,paypal,local',
            'payment_method_data' => 'required|array',
        ]);

        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.payment-method-not-found'),
            ], 404);
        }

        try {
            // Create payment method on gateway
            $gatewayResult = $this->gatewayManager->createPaymentMethod(
                $tenant,
                $request->gateway_type,
                $request->payment_method_data
            );

            // Create local payment method record
            $paymentMethod = PaymentMethod::create([
                'tenant_id' => $tenant->id,
                'gateway_type' => $request->gateway_type,
                'gateway_customer_id' => $gatewayResult['customer_id'],
                'gateway_payment_method_id' => $gatewayResult['payment_method_id'],
                'type' => $gatewayResult['type'],
                'brand' => $gatewayResult['brand'] ?? null,
                'last_four' => $gatewayResult['last_four'] ?? null,
                'expiry_month' => $gatewayResult['expiry_month'] ?? null,
                'expiry_year' => $gatewayResult['expiry_year'] ?? null,
                'is_default' => $gatewayResult['is_default'] ?? false,
                'metadata' => $gatewayResult['metadata'] ?? [],
            ]);

            return response()->json([
                'message' => __('tenant::app.billing.payment-methods.add-success'),
                'payment_method' => $paymentMethod,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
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
        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.payment-method-not-found'),
            ], 404);
        }

        $paymentMethod = PaymentMethod::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$paymentMethod) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.payment-method-not-found'),
            ], 404);
        }

        try {
            // Delete from gateway
            $this->gatewayManager->deletePaymentMethod($paymentMethod);

            // Delete local record (soft delete)
            $paymentMethod->delete();

            return response()->json([
                'message' => __('tenant::app.billing.payment-methods.remove-success'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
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
        $tenant = TenantFacade::get();

        if (!$tenant) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.payment-method-not-found'),
            ], 404);
        }

        $paymentMethod = PaymentMethod::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$paymentMethod) {
            return response()->json([
                'message' => __('tenant::app.billing.errors.payment-method-not-found'),
            ], 404);
        }

        try {
            $paymentMethod->markAsDefault();

            return response()->json([
                'message' => __('tenant::app.billing.payment-methods.default-success'),
                'payment_method' => $paymentMethod,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
