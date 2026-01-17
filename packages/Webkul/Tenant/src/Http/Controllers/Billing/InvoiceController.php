<?php

namespace Webkul\Tenant\Http\Controllers\Billing;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Http\Controllers\Controller;

/**
 * Invoice Controller
 *
 * Manages invoice viewing and downloading.
 * Will be fully implemented in subtask 7.4.
 */
class InvoiceController extends Controller
{
    /**
     * Display list of invoices.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        // Implementation in subtask 7.4
        return view('billing::invoices.index');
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
        // Implementation in subtask 7.4
        return view('billing::invoices.show');
    }

    /**
     * Download invoice as PDF.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function download(Request $request, int $id): BinaryFileResponse
    {
        // Implementation in subtask 7.4
        // Will generate PDF and return download response
    }
}
