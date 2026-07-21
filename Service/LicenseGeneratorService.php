<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Service;

/**
 * Generates cryptographically secure license keys and per-license HMAC secrets.
 *
 * License Key format : UUID v4 (RFC 4122) — 36 chars, e.g. 550e8400-e29b-41d4-a716-446655440000
 * HMAC Secret format  : 256-bit (32 bytes) random, returned as 64-char lowercase hex
 *
 * Keys are generated using random_bytes() which reads from the OS CSPRNG.
 * Never derive keys from customer name, module name, date, or any predictable value.
 */
class LicenseGeneratorService
{
    /**
     * Generate a new UUID v4 license key.
     *
     * @return string  36-character UUID v4, e.g. "550e8400-e29b-41d4-a716-446655440000"
     * @throws \RuntimeException If the system CSPRNG is unavailable
     */
    public function generateKey(): string
    {
        $bytes = random_bytes(16);

        // Set version (4) and variant bits per RFC 4122 §4.4
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Generate a 256-bit HMAC secret for request signing.
     *
     * @return string  64-character lowercase hex string
     * @throws \RuntimeException If the system CSPRNG is unavailable
     */
    public function generateSecret(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate that a string matches UUID v4 format.
     *
     * @param string $key
     * @return bool
     */
    public function isValidKeyFormat(string $key): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $key
        );
    }
}
