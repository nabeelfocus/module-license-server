<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

/**
 * Normalises a raw domain string to a canonical form used for all DB lookups.
 *
 * Normalisation contract (identical implementation must exist in Focus_Licensing client):
 *   1. Lowercase
 *   2. Trim whitespace
 *   3. Strip scheme (https?://)
 *   4. Strip credentials (user:pass@)
 *   5. Strip port (:8080)
 *   6. Strip path, query, fragment
 *   7. IDN to ASCII (punycode)
 *   8. Strip trailing dot
 *   9. Strip leading "www." only — other subdomains are preserved
 *
 * Classification (for domain_type column):
 *   local      : localhost, *.local, *.test, RFC-1918 IPs, loopback
 *   staging    : staging.*, dev.*, uat.*, *.ngrok.io, *.loca.lt
 *   ip         : public IP address
 *   production : everything else
 */
class DomainNormalizerService
{
    private const STAGING_PATTERNS = [
        '/^[^.]*staging[^.]*\./i', // staging.*, mcstaging.*, staging2.*, …
        '/^dev\./i',
        '/^uat\./i',
        '/^test\./i',
        '/\.ngrok\.io$/i',
        '/\.loca\.lt$/i',
        '/\.tunnel\.me$/i',
    ];

    private const LOCAL_HOSTNAMES = ['localhost', '127.0.0.1', '::1'];

    /**
     * Normalise a raw domain/URL to its canonical form.
     *
     * @param string $raw
     * @return string
     */
    public function normalize(string $raw): string
    {
        $domain = strtolower(trim($raw));

        // Strip scheme
        $domain = preg_replace('#^https?://#', '', $domain);

        // Strip credentials
        $domain = preg_replace('#^[^@]+@#', '', $domain);

        // Strip path/query/fragment
        $domain = explode('/', $domain)[0];
        $domain = explode('?', $domain)[0];
        $domain = explode('#', $domain)[0];

        // Strip port
        $domain = preg_replace('/:\d+$/', '', $domain);

        // IDN to ASCII (if intl extension available)
        if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7E]/', $domain)) {
            $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii !== false) {
                $domain = $ascii;
            }
        }

        // Strip trailing dot
        $domain = rtrim($domain, '.');

        // Strip leading www. only
        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        }

        return $domain;
    }

    /**
     * Classify a normalised domain into one of: local | staging | ip | production
     *
     * @param string $normalized
     * @return string
     */
    public function classify(string $normalized): string
    {
        if (in_array($normalized, self::LOCAL_HOSTNAMES, true)) {
            return 'local';
        }

        // RFC-1918 private ranges + loopback
        if (filter_var($normalized, FILTER_VALIDATE_IP)) {
            if (filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return 'local';
            }
            return 'ip';
        }

        // .local, .test TLDs
        if (preg_match('/\.(local|test|localhost)$/i', $normalized)) {
            return 'local';
        }

        foreach (self::STAGING_PATTERNS as $pattern) {
            if (preg_match($pattern, $normalized)) {
                return 'staging';
            }
        }

        return 'production';
    }
}
