<?php

use Illuminate\Support\Facades\Route;
use Webkul\Tenant\Http\Controllers\SuperAdminController;
use Webkul\Tenant\Http\Controllers\TenantBrandingController;
use Webkul\Tenant\Http\Controllers\TenantInvitationController;

/**
 * Tenant invitation routes.
 */
Route::group(['middleware' => ['web']], function () {
    /**
     * Public invitation routes (no auth required).
     */
    Route::get('tenant/invitation/accept/{token}', [TenantInvitationController::class, 'acceptForm'])
        ->name('tenant.invitation.accept.form')
        ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

    Route::post('tenant/invitation/accept/{token}', [TenantInvitationController::class, 'accept'])
        ->name('tenant.invitation.accept')
        ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
});

/**
 * Tenant invitation management routes (requires authentication).
 */
Route::group(['middleware' => ['web', 'user']], function () {
    Route::prefix('admin')->group(function () {
        /**
         * Invitation management.
         */
        Route::prefix('tenant/invitations')->group(function () {
            Route::get('', [TenantInvitationController::class, 'index'])
                ->name('tenant.invitations.index');

            Route::post('', [TenantInvitationController::class, 'store'])
                ->name('tenant.invitations.store');

            Route::post('{id}/resend', [TenantInvitationController::class, 'resend'])
                ->name('tenant.invitations.resend');

            Route::delete('{id}', [TenantInvitationController::class, 'destroy'])
                ->name('tenant.invitations.destroy');
        });

        /**
         * Tenant branding settings.
         */
        Route::prefix('tenant/branding')->group(function () {
            Route::get('edit', [TenantBrandingController::class, 'edit'])
                ->name('admin.tenant.branding.edit');

            Route::get('settings', [TenantBrandingController::class, 'get'])
                ->name('admin.tenant.branding.get');

            Route::put('update', [TenantBrandingController::class, 'update'])
                ->name('admin.tenant.branding.update');
        });

        /**
         * Super admin routes.
         */
        Route::prefix('super-admin')->middleware([\Webkul\Tenant\Http\Middleware\IsSuperAdmin::class])->group(function () {
            Route::get('/', [SuperAdminController::class, 'index'])
                ->name('admin.super-admin.dashboard');

            Route::prefix('tenants')->group(function () {
                Route::get('/', [SuperAdminController::class, 'tenants'])
                    ->name('admin.super-admin.tenants.index');

                Route::get('{id}', [SuperAdminController::class, 'showTenant'])
                    ->name('admin.super-admin.tenants.show');

                Route::patch('{id}/activate', [SuperAdminController::class, 'activateTenant'])
                    ->name('admin.super-admin.tenants.activate');

                Route::patch('{id}/deactivate', [SuperAdminController::class, 'deactivateTenant'])
                    ->name('admin.super-admin.tenants.deactivate');
            });
        });
    });
});
