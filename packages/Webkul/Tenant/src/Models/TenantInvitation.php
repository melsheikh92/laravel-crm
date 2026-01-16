<?php

namespace Webkul\Tenant\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\TenantInvitation as TenantInvitationContract;

class TenantInvitation extends Model implements TenantInvitationContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'email',
        'token',
        'role_id',
        'name',
        'expires_at',
        'accepted_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'expires_at'  => 'datetime',
        'accepted_at' => 'datetime',
    ];

    /**
     * Get the tenant that owns the invitation.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Get the role associated with the invitation.
     */
    public function role()
    {
        return $this->belongsTo(\Webkul\User\Models\RoleProxy::modelClass());
    }

    /**
     * Get the user created from the invitation (if accepted).
     */
    public function user()
    {
        return $this->belongsTo(\Webkul\User\Models\UserProxy::modelClass(), 'email', 'email');
    }

    /**
     * Scope a query to only include pending invitations.
     */
    public function scopePending($query)
    {
        return $query->whereNull('accepted_at')
            ->where('expires_at', '>', Carbon::now());
    }

    /**
     * Scope a query to only include accepted invitations.
     */
    public function scopeAccepted($query)
    {
        return $query->whereNotNull('accepted_at');
    }

    /**
     * Scope a query to only include expired invitations.
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', Carbon::now());
    }

    /**
     * Check if the invitation is pending.
     */
    public function isPending(): bool
    {
        return is_null($this->accepted_at) && !$this->isExpired();
    }

    /**
     * Check if the invitation has been accepted.
     */
    public function isAccepted(): bool
    {
        return !is_null($this->accepted_at);
    }

    /**
     * Check if the invitation has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Mark the invitation as accepted.
     */
    public function markAsAccepted(): bool
    {
        $this->accepted_at = Carbon::now();

        return $this->save();
    }

    /**
     * Generate a unique invitation token.
     */
    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Get expiration date for a new invitation.
     */
    public static function getExpirationDate(): Carbon
    {
        $days = config('tenant.invitation.expiration_days', 7);

        return Carbon::now()->addDays($days);
    }

    /**
     * Find invitation by token.
     */
    public static function findByToken(string $token): ?self
    {
        return static::where('token', $token)->first();
    }

    /**
     * Find valid invitation by token (not expired and not accepted).
     */
    public static function findValidByToken(string $token): ?self
    {
        return static::pending()->where('token', $token)->first();
    }
}
