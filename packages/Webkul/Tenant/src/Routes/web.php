<?php

use Illuminate\Support\Facades\Route;
use Webkul\Tenant\Http\Controllers\SuperAdminController;
use Webkul\Tenant\Http\Controllers\TenantBrandingController;
use Webkul\Tenant\Http\Controllers\TenantDomainController;
use Webkul\Tenant\Http\Controllers\TenantInvitationController;
use Webkul\Tenant\Http\Controllers\TenantRegistrationController;
use Webkul\Tenant\Http\Controllers\TenantUsageController;

/**
 * Tenant registration routes (public).
 */
Route::group(['middleware' => ['web']], function () {
    Route::get('tenant/register', [TenantRegistrationController::class, 'showRegistrationForm'])
        ->name('tenant.registration.form');

    Route::get('tenant/registration/plans', [TenantRegistrationController::class, 'getPlans'])
        ->name('tenant.registration.plans');

    Route::post('tenant/registration/check-subdomain', [TenantRegistrationController::class, 'checkSubdomain'])
        ->name('tenant.registration.check-subdomain');

    Route::post('tenant/registration/validate-step', [TenantRegistrationController::class, 'validateStep'])
        ->name('tenant.registration.validate-step');

    Route::post('tenant/registration/register', [TenantRegistrationController::class, 'register'])
        ->name('tenant.registration.register');
});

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
         * Tenant custom domains.
         */
        Route::prefix('tenant/domains')->group(function () {
            Route::get('/', [TenantDomainController::class, 'index'])
                ->name('admin.tenant.domains.index');

            Route::post('/', [TenantDomainController::class, 'store'])
                ->name('admin.tenant.domains.store');

            Route::post('{id}/verify', [TenantDomainController::class, 'verify'])
                ->name('admin.tenant.domains.verify');

            Route::post('{id}/set-primary', [TenantDomainController::class, 'setPrimary'])
                ->name('admin.tenant.domains.set-primary');

            Route::post('{id}/check-ssl', [TenantDomainController::class, 'checkSsl'])
                ->name('admin.tenant.domains.check-ssl');

            Route::delete('{id}', [TenantDomainController::class, 'destroy'])
                ->name('admin.tenant.domains.destroy');
        });

        /**
         * Tenant usage dashboard.
         */
        Route::prefix('tenant/usage')->group(function () {
            Route::get('/', [TenantUsageController::class, 'index'])
                ->name('admin.tenant.usage.index');

            Route::get('/data', [TenantUsageController::class, 'getData'])
                ->name('admin.tenant.usage.data');

            Route::post('/recalculate', [TenantUsageController::class, 'recalculate'])
                ->name('admin.tenant.usage.recalculate');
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

                Route::get('create', [SuperAdminController::class, 'create'])
                    ->name('admin.super-admin.tenants.create');

                Route::post('/', [SuperAdminController::class, 'store'])
                    ->name('admin.super-admin.tenants.store');

                Route::get('{id}', [SuperAdminController::class, 'showTenant'])
                    ->name('admin.super-admin.tenants.show');

                Route::get('{id}/edit', [SuperAdminController::class, 'edit'])
                    ->name('admin.super-admin.tenants.edit');

                Route::put('{id}', [SuperAdminController::class, 'update'])
                    ->name('admin.super-admin.tenants.update');

                Route::delete('{id}', [SuperAdminController::class, 'destroy'])
                    ->name('admin.super-admin.tenants.destroy');

                Route::patch('{id}/activate', [SuperAdminController::class, 'activateTenant'])
                    ->name('admin.super-admin.tenants.activate');

                Route::patch('{id}/deactivate', [SuperAdminController::class, 'deactivateTenant'])
                    ->name('admin.super-admin.tenants.deactivate');

                Route::get('{id}/subscription', [SuperAdminController::class, 'editSubscription'])
                    ->name('admin.super-admin.tenants.subscription.edit');

                Route::put('{id}/subscription', [SuperAdminController::class, 'updateSubscription'])
                    ->name('admin.super-admin.tenants.subscription.update');
            });
        });
    });
});
