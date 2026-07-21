<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;

/**
 * Machine-facing license API consumed by the Focus_Licensing client module.
 *
 * Authentication model:
 *   activate()   — authenticated by license key possession only (bootstrap call).
 *                  Rate-limited strictly. Returns HMAC secret once on success.
 *   validate()   — requires HMAC request signing headers:
 *                    X-Focus-Key, X-Focus-Timestamp, X-Focus-Nonce, X-Focus-Signature
 *                  Signature = HMAC-SHA256(secret, "METHOD|PATH|timestamp|nonce|sha256(body)")
 *   deactivate() — requires HMAC signing (same as validate).
 *   renew()      — requires HMAC signing; called by client on manual renewal confirmation.
 *
 * Methods never throw for business outcomes — every outcome is expressed as a
 * ValidationResult with a machine code, so callers have one uniform contract.
 */
interface LicenseValidationInterface
{
    /**
     * Register (or re-register) the calling domain with a license.
     * Idempotent: re-activating an existing (key, domain) pair returns current state.
     *
     * @param string $licenseKey
     * @param string $domain        Raw domain as submitted; normalised server-side
     * @param string[] $modules     Array of installed Magento module names being licensed
     * @param string $magentoVersion
     * @param string $phpVersion
     * @return \Focus\LicenseServer\Api\Data\ValidationResultInterface
     */
    public function activate(
        string $licenseKey,
        string $domain,
        array $modules = [],
        string $magentoVersion = '',
        string $phpVersion = ''
    ): ValidationResultInterface;

    /**
     * Daily heartbeat: verify the license is still valid for this domain.
     * Requires HMAC request signing.
     *
     * The response always carries the full signed license state including
     * license_revision. $licenseRevision is the revision the client currently
     * holds — logged server-side so admins can see which stores are stale.
     *
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @param int $licenseRevision Revision of the client's cached state (0 = unknown)
     * @param string $source "" for normal validation; "test_connection" for the
     *                       read-only admin diagnostics probe (logged separately,
     *                       does not stamp last_validated_at)
     * @return \Focus\LicenseServer\Api\Data\ValidationResultInterface
     */
    public function validate(
        string $licenseKey,
        string $domain,
        array $modules = [],
        int $licenseRevision = 0,
        string $source = ''
    ): ValidationResultInterface;

    /**
     * Release the domain slot. Idempotent. Requires HMAC request signing.
     *
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @return \Focus\LicenseServer\Api\Data\ValidationResultInterface
     */
    public function deactivate(
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface;

    /**
     * Extend the license expiry after a manual renewal. Requires HMAC request signing.
     * The server admin must have already extended the expiry via the admin UI —
     * this call simply re-fetches and caches the updated state.
     *
     * @param string $licenseKey
     * @param string $domain
     * @param string[] $modules
     * @return \Focus\LicenseServer\Api\Data\ValidationResultInterface
     */
    public function renew(
        string $licenseKey,
        string $domain,
        array $modules = []
    ): ValidationResultInterface;
}
