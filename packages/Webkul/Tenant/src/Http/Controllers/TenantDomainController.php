<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Webkul\Tenant\Models\TenantDomain;
use Webkul\Tenant\Services\DomainVerificationService;

class TenantDomainController
{
    /**
     * Domain Verification Service.
     *
     * @var \Webkul\Tenant\Services\DomainVerificationService
     */
    protected $verificationService;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\DomainVerificationService  $verificationService
     * @return void
     */
    public function __construct(DomainVerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    /**
     * Display a listing of the domains for current tenant.
     *
     * @return \Illuminate\View\View
     */
    public function index(): View
    {
        $tenant = tenant();

        if (!$tenant) {
            abort(400, trans('tenant::app.domain.no-tenant-context'));
        }

        $domains = TenantDomain::where('tenant_id', $tenant->id)
            ->orderBy('is_primary', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('tenant::domains.index', compact('domains'));
    }

    /**
     * Store a newly created domain in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.domain.no-tenant-context'),
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255|regex:/^[a-zA-Z0-9][a-zA-Z0-9-_.]*\.[a-zA-Z]{2,}$/',
            'verification_method' => 'required|in:dns,http',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => trans('tenant::app.domain.validation-failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $domain = $request->input('domain');
        $domain = strtolower(preg_replace('/^https?:\/\//', '', $domain));
        $domain = rtrim($domain, '/');

        // Check if domain already exists
        $existingDomain = TenantDomain::where('domain', $domain)->first();
        if ($existingDomain) {
            return response()->json([
                'message' => trans('tenant::app.domain.already-exists'),
            ], 409);
        }

        // Check DNS configuration
        $dnsCheck = $this->verificationService->checkDnsConfiguration($domain);
        if (!$dnsCheck['success']) {
            return response()->json([
                'message' => trans('tenant::app.domain.dns-not-configured'),
                'details' => $dnsCheck,
            ], 400);
        }

        // Check if this is the first domain (should be primary)
        $domainCount = TenantDomain::where('tenant_id', $tenant->id)->count();
        $isPrimary = $domainCount === 0;

        // Create domain record
        $tenantDomain = TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => $domain,
            'verification_token' => TenantDomain::generateVerificationToken(),
            'verification_method' => $request->input('verification_method', 'dns'),
            'is_primary' => $isPrimary,
        ]);

        // Check SSL certificate
        $sslCheck = $this->verificationService->checkSslCertificate($domain);
        if ($sslCheck['success']) {
            $tenantDomain->update([
                'ssl_enabled' => true,
                'ssl_expires_at' => $sslCheck['ssl_expires_at'],
            ]);
        }

        return response()->json([
            'message' => trans('tenant::app.domain.create-success'),
            'data' => [
                'id' => $tenantDomain->id,
                'domain' => $tenantDomain->domain,
                'verification_method' => $tenantDomain->verification_method,
                'verification_token' => $tenantDomain->verification_token,
                'is_verified' => $tenantDomain->is_verified,
                'is_primary' => $tenantDomain->is_primary,
                'ssl_enabled' => $tenantDomain->ssl_enabled,
                'dns_record' => $tenantDomain->getDnsVerificationRecord(),
                'http_url' => $tenantDomain->getHttpVerificationUrl(),
                'ssl_status' => $sslCheck,
            ],
        ], 201);
    }

    /**
     * Verify domain ownership.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function verify(Request $request, int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.domain.no-tenant-context'),
            ], 400);
        }

        $domain = TenantDomain::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$domain) {
            return response()->json([
                'message' => trans('tenant::app.domain.not-found'),
            ], 404);
        }

        if ($domain->is_verified) {
            return response()->json([
                'message' => trans('tenant::app.domain.already-verified'),
            ], 400);
        }

        // Perform verification
        $result = $this->verificationService->verify($domain);

        if ($result['success']) {
            $domain->markAsVerified();
        }

        return response()->json([
            'message' => $result['message'],
            'data' => [
                'id' => $domain->id,
                'domain' => $domain->domain,
                'is_verified' => $domain->is_verified,
                'verified_at' => $domain->verified_at,
            ],
        ], $result['success'] ? 200 : 400);
    }

    /**
     * Set domain as primary.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function setPrimary(Request $request, int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.domain.no-tenant-context'),
            ], 400);
        }

        $domain = TenantDomain::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$domain) {
            return response()->json([
                'message' => trans('tenant::app.domain.not-found'),
            ], 404);
        }

        if (!$domain->is_verified) {
            return response()->json([
                'message' => trans('tenant::app.domain.must-be-verified'),
            ], 400);
        }

        $domain->setAsPrimary();

        return response()->json([
            'message' => trans('tenant::app.domain.set-primary-success'),
            'data' => [
                'id' => $domain->id,
                'domain' => $domain->domain,
                'is_primary' => $domain->is_primary,
            ],
        ]);
    }

    /**
     * Remove the specified domain from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.domain.no-tenant-context'),
            ], 400);
        }

        $domain = TenantDomain::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$domain) {
            return response()->json([
                'message' => trans('tenant::app.domain.not-found'),
            ], 404);
        }

        // Prevent deleting primary domain if it's the only one
        if ($domain->is_primary) {
            $domainCount = TenantDomain::where('tenant_id', $tenant->id)->count();
            if ($domainCount === 1) {
                return response()->json([
                    'message' => trans('tenant::app.domain.cannot-delete-primary'),
                ], 400);
            }
        }

        $domain->delete();

        return response()->json([
            'message' => trans('tenant::app.domain.delete-success'),
        ]);
    }

    /**
     * Check SSL certificate for a domain.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkSsl(Request $request, int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.domain.no-tenant-context'),
            ], 400);
        }

        $domain = TenantDomain::where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if (!$domain) {
            return response()->json([
                'message' => trans('tenant::app.domain.not-found'),
            ], 404);
        }

        $sslCheck = $this->verificationService->checkSslCertificate($domain->domain);

        if ($sslCheck['success']) {
            $domain->update([
                'ssl_enabled' => true,
                'ssl_expires_at' => $sslCheck['ssl_expires_at'],
            ]);
        }

        return response()->json([
            'message' => $sslCheck['message'],
            'data' => [
                'id' => $domain->id,
                'domain' => $domain->domain,
                'ssl_enabled' => $sslCheck['ssl_enabled'],
                'ssl_expires_at' => $sslCheck['ssl_expires_at'],
                'ssl_status' => $sslCheck,
            ],
        ]);
    }
}
