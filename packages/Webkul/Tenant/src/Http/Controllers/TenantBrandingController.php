<?php

namespace Webkul\Tenant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Webkul\Tenant\Services\TenantSettings;

class TenantBrandingController
{
    /**
     * Tenant Settings Service.
     *
     * @var \Webkul\Tenant\Services\TenantSettings
     */
    protected $tenantSettings;

    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Tenant\Services\TenantSettings  $tenantSettings
     * @return void
     */
    public function __construct(protected TenantSettings $settingsService)
    {
        $this->tenantSettings = $settingsService;
    }

    /**
     * Display the branding settings form.
     *
     * @return \Illuminate\View\View
     */
    public function edit()
    {
        $tenant = tenant();

        if (!$tenant) {
            abort(400, 'No tenant context found');
        }

        $branding = [
            'logo' => $this->tenantSettings->get('branding.logo'),
            'favicon' => $this->tenantSettings->get('branding.favicon'),
            'name' => $this->tenantSettings->get('branding.name'),
            'tagline' => $this->tenantSettings->get('branding.tagline'),
            'primary_color' => $this->tenantSettings->get('branding.primary_color'),
            'secondary_color' => $this->tenantSettings->get('branding.secondary_color'),
        ];

        return view('tenant::branding.edit', compact('branding'));
    }

    /**
     * Update the branding settings.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.branding.no-tenant-context'),
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:2048',
            'favicon' => 'nullable|image|mimes:ico,png,jpg,jpeg,webp|max:1024',
            'name' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'primary_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => trans('tenant::app.branding.validation-failed'),
                'errors' => $validator->errors(),
            ], 422);
        }

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $this->handleLogoUpload($request->file('logo'), $tenant->id);
        } elseif ($request->has('remove_logo') && $request->get('remove_logo')) {
            $this->removeLogo($tenant->id);
        }

        // Handle favicon upload
        if ($request->hasFile('favicon')) {
            $this->handleFaviconUpload($request->file('favicon'), $tenant->id);
        } elseif ($request->has('remove_favicon') && $request->get('remove_favicon')) {
            $this->removeFavicon($tenant->id);
        }

        // Update text settings
        if ($request->has('name')) {
            $this->tenantSettings->set('branding.name', $request->input('name'));
        }

        if ($request->has('tagline')) {
            $this->tenantSettings->set('branding.tagline', $request->input('tagline'));
        }

        // Update color settings
        if ($request->has('primary_color')) {
            $this->tenantSettings->set('branding.primary_color', $request->input('primary_color'));
        }

        if ($request->has('secondary_color')) {
            $this->tenantSettings->set('branding.secondary_color', $request->input('secondary_color'));
        }

        return response()->json([
            'message' => trans('tenant::app.branding.update-success'),
        ]);
    }

    /**
     * Handle logo upload.
     *
     * @param  \Illuminate\Http\UploadedFile  $file
     * @param  int  $tenantId
     * @return void
     */
    protected function handleLogoUpload($file, int $tenantId): void
    {
        // Delete old logo if exists
        $oldLogo = $this->tenantSettings->get('branding.logo');
        if ($oldLogo && Storage::exists($oldLogo)) {
            Storage::delete($oldLogo);
        }

        // Store new logo
        $path = $file->store('tenants/' . $tenantId . '/branding', 'public');
        $this->tenantSettings->set('branding.logo', $path);
    }

    /**
     * Handle favicon upload.
     *
     * @param  \Illuminate\Http\UploadedFile  $file
     * @param  int  $tenantId
     * @return void
     */
    protected function handleFaviconUpload($file, int $tenantId): void
    {
        // Delete old favicon if exists
        $oldFavicon = $this->tenantSettings->get('branding.favicon');
        if ($oldFavicon && Storage::exists($oldFavicon)) {
            Storage::delete($oldFavicon);
        }

        // Store new favicon
        $path = $file->store('tenants/' . $tenantId . '/branding', 'public');
        $this->tenantSettings->set('branding.favicon', $path);
    }

    /**
     * Remove logo.
     *
     * @param  int  $tenantId
     * @return void
     */
    protected function removeLogo(int $tenantId): void
    {
        $logo = $this->tenantSettings->get('branding.logo');
        if ($logo && Storage::exists($logo)) {
            Storage::delete($logo);
        }
        $this->tenantSettings->set('branding.logo', null);
    }

    /**
     * Remove favicon.
     *
     * @param  int  $tenantId
     * @return void
     */
    protected function removeFavicon(int $tenantId): void
    {
        $favicon = $this->tenantSettings->get('branding.favicon');
        if ($favicon && Storage::exists($favicon)) {
            Storage::delete($favicon);
        }
        $this->tenantSettings->set('branding.favicon', null);
    }

    /**
     * Get branding settings as JSON.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function get(): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return response()->json([
                'message' => trans('tenant::app.branding.no-tenant-context'),
            ], 400);
        }

        $branding = [
            'logo' => $this->tenantSettings->get('branding.logo'),
            'favicon' => $this->tenantSettings->get('branding.favicon'),
            'name' => $this->tenantSettings->get('branding.name'),
            'tagline' => $this->tenantSettings->get('branding.tagline'),
            'primary_color' => $this->tenantSettings->get('branding.primary_color'),
            'secondary_color' => $this->tenantSettings->get('branding.secondary_color'),
        ];

        return response()->json([
            'data' => $branding,
        ]);
    }
}
