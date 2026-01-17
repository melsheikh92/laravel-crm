<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Tenant as TenantFacade;
use App\Http\Controllers\Controller;
use Webkul\Tenant\Models\Invoice;
use Webkul\Tenant\Services\InvoiceService;

/**
 * Invoice Controller
 *
 * Manages invoice viewing and downloading.
 */
class InvoiceController extends Controller
{
    /**
     * Invoice service instance.
     *
     * @var \Webkul\Tenant\Services\InvoiceService
     */
    protected InvoiceService $invoiceService;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\InvoiceService  $invoiceService
     * @return void
     */
    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Display list of invoices.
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

        $invoices = Invoice::where('tenant_id', $tenant->id)
            ->with(['subscription.plan', 'items'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant::billing.invoices.index', [
            'invoices' => $invoices,
        ]);
    }

    /**
     * Display specific invoice details.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function show(Request $request, int $id): View
    {
        $tenant = TenantFacade::get();

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        $invoice = Invoice::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->with(['subscription.plan', 'items', 'tenant'])
            ->firstOrFail();

        return view('tenant::billing.invoices.show', [
            'invoice' => $invoice,
        ]);
    }

    /**
     * Download invoice as PDF.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function download(Request $request, int $id)
    {
        $tenant = TenantFacade::get();

        if (!$tenant) {
            abort(404, 'Tenant not found');
        }

        $invoice = Invoice::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->with(['subscription.plan', 'items', 'tenant'])
            ->firstOrFail();

        try {
            $pdfPath = $this->invoiceService->generatePdf($invoice);

            return response()->download($pdfPath, "invoice-{$invoice->invoice_number}.pdf");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
