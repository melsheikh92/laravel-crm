<?php

namespace Webkul\Tenant\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Webkul\Tenant\Models\TenantDomain;

class DomainVerificationService
{
    /**
     * Verify domain ownership via DNS TXT record.
     *
     * @param  \Webkul\Tenant\Models\TenantDomain  $domain
     * @return array
     */
    public function verifyViaDns(TenantDomain $domain): array
    {
        try {
            $hostname = $domain->domain;
            $expectedToken = $domain->verification_token;

            // Get DNS TXT records for the domain
            $records = dns_get_record($hostname, DNS_TXT);

            if ($records === false || empty($records)) {
                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.dns-no-records'),
                    'records_found' => 0,
                ];
            }

            // Check if any TXT record contains the verification token
            foreach ($records as $record) {
                if (isset($record['txt']) && is_array($record['txt'])) {
                    foreach ($record['txt'] as $txt) {
                        if (trim($txt) === $expectedToken) {
                            return [
                                'success' => true,
                                'message' => trans('tenant::app.domain.verification-success'),
                                'records_found' => count($records),
                                'verified_at' => now(),
                            ];
                        }
                    }
                } elseif (isset($record['txt']) && trim($record['txt']) === $expectedToken) {
                    return [
                        'success' => true,
                        'message' => trans('tenant::app.domain.verification-success'),
                        'records_found' => count($records),
                        'verified_at' => now(),
                    ];
                }
            }

            return [
                'success' => false,
                'message' => trans('tenant::app.domain.dns-token-not-found'),
                'records_found' => count($records),
                'expected_token' => $expectedToken,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => trans('tenant::app.domain.dns-lookup-failed', ['error' => $e->getMessage()]),
            ];
        }
    }

    /**
     * Verify domain ownership via HTTP file.
     *
     * @param  \Webkul\Tenant\Models\TenantDomain  $domain
     * @return array
     */
    public function verifyViaHttp(TenantDomain $domain): array
    {
        try {
            $url = $domain->getHttpVerificationUrl();
            $expectedToken = $domain->verification_token;

            $response = Http::timeout(10)->get($url);

            if ($response->successful()) {
                $content = trim($response->body());

                if ($content === $expectedToken) {
                    return [
                        'success' => true,
                        'message' => trans('tenant::app.domain.verification-success'),
                        'verified_at' => now(),
                    ];
                }

                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.http-token-mismatch'),
                    'expected' => $expectedToken,
                    'received' => substr($content, 0, 100),
                ];
            }

            return [
                'success' => false,
                'message' => trans('tenant::app.domain.http-verification-failed'),
                'status_code' => $response->status(),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => trans('tenant::app.domain.http-request-failed', ['error' => $e->getMessage()]),
            ];
        }
    }

    /**
     * Verify domain based on its verification method.
     *
     * @param  \Webkul\Tenant\Models\TenantDomain  $domain
     * @return array
     */
    public function verify(TenantDomain $domain): array
    {
        if ($domain->verification_method === 'http') {
            return $this->verifyViaHttp($domain);
        }

        return $this->verifyViaDns($domain);
    }

    /**
     * Check if domain has valid DNS configuration.
     *
     * @param  string  $domain
     * @return array
     */
    public function checkDnsConfiguration(string $domain): array
    {
        try {
            $records = @dns_get_record($domain, DNS_A + DNS_CNAME);

            if ($records === false || empty($records)) {
                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.no-dns-records'),
                    'has_records' => false,
                ];
            }

            return [
                'success' => true,
                'message' => trans('tenant::app.domain.dns-configured'),
                'has_records' => true,
                'records' => $records,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => trans('tenant::app.domain.dns-check-failed', ['error' => $e->getMessage()]),
                'has_records' => false,
            ];
        }
    }

    /**
     * Check SSL certificate for domain.
     *
     * @param  string  $domain
     * @return array
     */
    public function checkSslCertificate(string $domain): array
    {
        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);

            $client = @stream_socket_client(
                'ssl://' . $domain . ':443',
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (!$client) {
                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.ssl-not-configured'),
                    'ssl_enabled' => false,
                ];
            }

            $cert = stream_context_get_params($client);
            fclose($client);

            if (!isset($cert['options']['ssl']['peer_certificate'])) {
                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.ssl-certificate-not-found'),
                    'ssl_enabled' => false,
                ];
            }

            $certInfo = openssl_x509_parse($cert['options']['ssl']['peer_certificate']);

            if (!$certInfo) {
                return [
                    'success' => false,
                    'message' => trans('tenant::app.domain.ssl-certificate-invalid'),
                    'ssl_enabled' => false,
                ];
            }

            $validTo = isset($certInfo['validTo_time_t'])
                ? \Carbon\Carbon::createFromTimestamp($certInfo['validTo_time_t'])
                : null;

            return [
                'success' => true,
                'message' => trans('tenant::app.domain.ssl-valid'),
                'ssl_enabled' => true,
                'ssl_expires_at' => $validTo,
                'issuer' => $certInfo['issuer']['O'] ?? 'Unknown',
                'subject' => $certInfo['subject']['CN'] ?? 'Unknown',
                'is_valid' => $validTo ? $validTo->isFuture() : false,
                'days_until_expiry' => $validTo ? now()->diffInDays($validTo, false) : null,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => trans('tenant::app.domain.ssl-check-failed', ['error' => $e->getMessage()]),
                'ssl_enabled' => false,
            ];
        }
    }
}
