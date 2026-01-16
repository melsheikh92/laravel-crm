<?php

namespace Webkul\Tenant\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Webkul\Tenant\Mails\TenantInvitationMail;
use Webkul\Tenant\Models\TenantInvitation;
use Webkul\User\Models\User;
use Webkul\User\Repositories\RoleRepository;
use Webkul\User\Repositories\UserRepository;

class TenantInvitationController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected UserRepository $userRepository,
        protected RoleRepository $roleRepository
    ) {}

    /**
     * Store a newly created invitation in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'   => 'required|email',
            'role_id' => 'required|integer|exists:roles,id',
            'name'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.validation-error'),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tenant = tenant();

        if (!$tenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.no-tenant-context'),
            ], 400);
        }

        // Check if user already exists with this email in current tenant
        $existingUser = $this->userRepository
            ->where('tenant_id', $tenant->id)
            ->where('email', $request->email)
            ->first();

        if ($existingUser) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.user-exists'),
            ], 400);
        }

        // Check if there's already a pending invitation for this email
        $existingInvitation = TenantInvitation::pending()
            ->where('tenant_id', $tenant->id)
            ->where('email', $request->email)
            ->first();

        if ($existingInvitation) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.already-invited'),
            ], 400);
        }

        Event::dispatch('tenant.invitation.create.before');

        // Create invitation
        $invitation = TenantInvitation::create([
            'tenant_id'  => $tenant->id,
            'email'      => $request->email,
            'token'      => TenantInvitation::generateToken(),
            'role_id'    => $request->role_id,
            'name'       => $request->name,
            'expires_at' => TenantInvitation::getExpirationDate(),
        ]);

        // Generate accept URL
        $acceptUrl = $tenant->getUrl() . route('tenant.invitation.accept.form', ['token' => $invitation->token], false);

        // Send invitation email
        try {
            Mail::queue(new TenantInvitationMail($invitation, $acceptUrl));
        } catch (\Exception $e) {
            report($e);

            // Delete invitation if email fails
            $invitation->delete();

            return new JsonResponse([
                'message' => trans('tenant::app.invitation.email-failed'),
            ], 500);
        }

        Event::dispatch('tenant.invitation.create.after', $invitation);

        return new JsonResponse([
            'message'    => trans('tenant::app.invitation.create-success'),
            'invitation' => $invitation,
        ], 201);
    }

    /**
     * Show the invitation acceptance form.
     */
    public function acceptForm(Request $request, string $token): View|JsonResponse
    {
        $invitation = TenantInvitation::findValidByToken($token);

        if (!$invitation) {
            return view('tenant::invitations.invalid', [
                'message' => trans('tenant::app.invitation.invalid-or-expired'),
            ]);
        }

        $tenant = $invitation->tenant;

        return view('tenant::invitations.accept', [
            'invitation' => $invitation,
            'tenant'     => $tenant,
        ]);
    }

    /**
     * Accept the invitation and create user account.
     */
    public function accept(Request $request, string $token): JsonResponse
    {
        $invitation = TenantInvitation::findValidByToken($token);

        if (!$invitation) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.invalid-or-expired'),
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'name'     => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.validation-error'),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tenant = $invitation->tenant;

        Event::dispatch('tenant.invitation.accept.before', $invitation);

        try {
            // Create user from invitation
            $user = $this->userRepository->create([
                'name'     => $request->name,
                'email'    => $invitation->email,
                'password' => bcrypt($request->password),
                'role_id'  => $invitation->role_id,
                'tenant_id'=> $tenant->id,
                'status'   => 1,
            ]);

            // Mark invitation as accepted
            $invitation->markAsAccepted();

            Event::dispatch('tenant.invitation.accept.after', $invitation, $user);

            return new JsonResponse([
                'message' => trans('tenant::app.invitation.accept-success'),
                'user'    => $user,
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return new JsonResponse([
                'message' => trans('tenant::app.invitation.accept-failed'),
            ], 500);
        }
    }

    /**
     * Display a listing of invitations for current tenant.
     */
    public function index(): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.no-tenant-context'),
            ], 400);
        }

        $invitations = TenantInvitation::with('role')
            ->where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return new JsonResponse([
            'data' => $invitations,
        ]);
    }

    /**
     * Remove the specified invitation from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.no-tenant-context'),
            ], 400);
        }

        $invitation = TenantInvitation::where('tenant_id', $tenant->id)
            ->findOrFail($id);

        if ($invitation->isAccepted()) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.cannot-delete-accepted'),
            ], 400);
        }

        Event::dispatch('tenant.invitation.delete.before', $invitation);

        $invitation->delete();

        Event::dispatch('tenant.invitation.delete.after', $invitation);

        return new JsonResponse([
            'message' => trans('tenant::app.invitation.delete-success'),
        ], 200);
    }

    /**
     * Resend an invitation email.
     */
    public function resend(int $id): JsonResponse
    {
        $tenant = tenant();

        if (!$tenant) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.no-tenant-context'),
            ], 400);
        }

        $invitation = TenantInvitation::where('tenant_id', $tenant->id)
            ->findOrFail($id);

        if ($invitation->isAccepted()) {
            return new JsonResponse([
                'message' => trans('tenant::app.invitation.already-accepted'),
            ], 400);
        }

        // Update token and expiration
        $invitation->token = TenantInvitation::generateToken();
        $invitation->expires_at = TenantInvitation::getExpirationDate();
        $invitation->save();

        // Generate accept URL
        $acceptUrl = $tenant->getUrl() . route('tenant.invitation.accept.form', ['token' => $invitation->token], false);

        // Send invitation email
        try {
            Mail::queue(new TenantInvitationMail($invitation, $acceptUrl));

            return new JsonResponse([
                'message' => trans('tenant::app.invitation.resend-success'),
            ], 200);
        } catch (\Exception $e) {
            report($e);

            return new JsonResponse([
                'message' => trans('tenant::app.invitation.email-failed'),
            ], 500);
        }
    }
}
