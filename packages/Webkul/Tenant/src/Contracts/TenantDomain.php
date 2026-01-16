<?php

namespace Webkul\Tenant\Contracts;

interface TenantDomain
{
    /**
     * Get the tenant that owns the domain.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function tenant();

    /**
     * Check if domain is verified.
     *
     * @return bool
     */
    public function isVerified();

    /**
     * Check if domain is primary.
     *
     * @return bool
     */
    public function isPrimary();

    /**
     * Mark domain as verified.
     *
     * @return bool
     */
    public function markAsVerified();

    /**
     * Mark domain as unverified.
     *
     * @return bool
     */
    public function markAsUnverified();

    /**
     * Set domain as primary.
     *
     * @return bool
     */
    public function setAsPrimary();

    /**
     * Get verification DNS record.
     *
     * @return string
     */
    public function getDnsVerificationRecord(): string;

    /**
     * Get verification HTTP URL.
     *
     * @return string
     */
    public function getHttpVerificationUrl(): string;

    /**
     * Generate verification token.
     *
     * @return string
     */
    public static function generateVerificationToken(): string;
}
