<?php

use Illuminate\Support\Facades\Route;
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
    });
});
