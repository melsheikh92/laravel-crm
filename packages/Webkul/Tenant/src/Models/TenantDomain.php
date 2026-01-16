<?php

namespace Webkul\Tenant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\TenantDomain as TenantDomainContract;

class TenantDomain extends Model implements TenantDomainContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'domain',
        'verification_token',
        'verification_method',
        'is_verified',
        'verified_at',
        'is_primary',
        'ssl_enabled',
        'ssl_expires_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_verified' => 'boolean',
        'is_primary' => 'boolean',
        'ssl_enabled' => 'boolean',
        'verified_at' => 'datetime',
        'ssl_expires_at' => 'datetime',
    ];

    /**
     * Get the tenant that owns the domain.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Scope a query to filter only verified domains.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope a query to filter only unverified domains.
     */
    public function scopeUnverified(Builder $query): Builder
    {
        return $query->where('is_verified', false);
    }

    /**
     * Scope a query to filter only primary domains.
     */
    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    /**
     * Scope a query to filter by verification method.
     */
    public function scopeWithVerificationMethod(Builder $query, string $method): Builder
    {
        return $query->where('verification_method', $method);
    }

    /**
     * Check if domain is verified.
     */
    public function isVerified(): bool
    {
        return $this->is_verified;
    }

    /**
     * Check if domain is primary.
     */
    public function isPrimary(): bool
    {
        return $this->is_primary;
    }

    /**
     * Mark domain as verified.
     */
    public function markAsVerified(): bool
    {
        $this->is_verified = true;
        $this->verified_at = now();

        return $this->save();
    }

    /**
     * Mark domain as unverified.
     */
    public function markAsUnverified(): bool
    {
        $this->is_verified = false;
        $this->verified_at = null;

        return $this->save();
    }

    /**
     * Set domain as primary.
     */
    public function setAsPrimary(): bool
    {
        // Remove primary status from other domains of the same tenant
        static::where('tenant_id', $this->tenant_id)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);

        $this->is_primary = true;

        return $this->save();
    }

    /**
     * Get verification DNS record.
     */
    public function getDnsVerificationRecord(): string
    {
        return $this->domain . '. IN TXT ' . $this->verification_token;
    }

    /**
     * Get verification HTTP URL.
     */
    public function getHttpVerificationUrl(): string
    {
        return 'https://' . $this->domain . '/.well-known/tenant-verification/' . $this->verification_token;
    }

    /**
     * Generate verification token.
     */
    public static function generateVerificationToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Check if SSL is valid.
     */
    public function isSslValid(): bool
    {
        if (!$this->ssl_enabled || !$this->ssl_expires_at) {
            return false;
        }

        return $this->ssl_expires_at->isFuture();
    }

    /**
     * Get SSL status.
     */
    public function getSslStatusAttribute(): string
    {
        if (!$this->ssl_enabled) {
            return 'none';
        }

        if (!$this->ssl_expires_at) {
            return 'unknown';
        }

        if ($this->ssl_expires_at->isPast()) {
            return 'expired';
        }

        if ($this->ssl_expires_at->diffInDays(now()) <= 30) {
            return 'expiring_soon';
        }

        return 'valid';
    }
}
