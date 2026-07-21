<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api\Data;

/**
 * License entity data contract.
 *
 * One license = one module_name on one or more domains.
 * Status transitions must go through LicenseStateManagerInterface — never call setStatus() directly.
 */
interface LicenseInterface
{
    public const LICENSE_ID     = 'license_id';
    public const LICENSE_KEY    = 'license_key';
    public const SECRET         = 'secret';
    public const LICENSEE_NAME  = 'licensee_name';
    public const LICENSEE_EMAIL = 'licensee_email';
    public const PLAN           = 'plan';
    public const STATUS         = 'status';
    public const EXPIRES_AT     = 'expires_at';
    public const MAX_DOMAINS    = 'max_domains';
    public const LICENSE_REVISION = 'license_revision';
    public const NOTES          = 'notes';
    public const CREATED_AT     = 'created_at';
    public const UPDATED_AT     = 'updated_at';

    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_ARCHIVED  = 'archived';

    public const PLAN_YEARLY     = 'YEARLY';
    public const PLAN_MONTHLY    = 'MONTHLY';
    public const PLAN_LIFETIME   = 'LIFETIME';
    public const PLAN_ENTERPRISE = 'ENTERPRISE';

    /**
     * @return int|null
     */
    public function getLicenseId(): ?int;

    /**
     * @return string
     */
    public function getLicenseKey(): string;

    /**
     * @param string $licenseKey
     * @return $this
     */
    public function setLicenseKey(string $licenseKey): self;

    /**
     * Encrypted per-license HMAC secret. Never expose in API responses except on first activation.
     *
     * @return string|null
     */
    public function getSecret(): ?string;

    /**
     * @param string $secret
     * @return $this
     */
    public function setSecret(string $secret): self;

    /**
     * @return string
     */
    public function getLicenseeName(): string;

    /**
     * @param string $name
     * @return $this
     */
    public function setLicenseeName(string $name): self;

    /**
     * @return string
     */
    public function getLicenseeEmail(): string;

    /**
     * @param string $email
     * @return $this
     */
    public function setLicenseeEmail(string $email): self;

    /**
     * License plan: YEARLY | MONTHLY | LIFETIME | ENTERPRISE.
     * Only YEARLY is used in Phase 1; the column exists to avoid future schema migration.
     *
     * @return string
     */
    public function getPlan(): string;

    /**
     * @param string $plan
     * @return $this
     */
    public function setPlan(string $plan): self;

    /**
     * Current license status.
     * Do NOT call setStatus() directly for transitions — use LicenseStateManagerInterface::transition().
     *
     * @return string
     */
    public function getStatus(): string;

    /**
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self;

    /**
     * Expiry date (Y-m-d H:i:s UTC). NULL = perpetual (LIFETIME plan).
     *
     * @return string|null
     */
    public function getExpiresAt(): ?string;

    /**
     * @param string|null $expiresAt
     * @return $this
     */
    public function setExpiresAt(?string $expiresAt): self;

    /**
     * The maximum number of production-class domains this license may be activated on.
     * Local and staging domains do not consume slots.
     *
     * @return int
     */
    public function getMaxDomains(): int;

    /**
     * @param int $maxDomains
     * @return $this
     */
    public function setMaxDomains(int $maxDomains): self;

    /**
     * @return string|null
     */
    public function getNotes(): ?string;

    /**
     * @param string|null $notes
     * @return $this
     */
    public function setNotes(?string $notes): self;

    /**
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Monotonic revision counter, bumped automatically on every save.
     * Included in every signed validation response so clients can detect
     * that the license changed since their cached copy.
     *
     * @return int
     */
    public function getLicenseRevision(): int;

    /**
     * @return string[]
     */
    public function getAllowedModules(): array;

    /**
     * @param string[] $allowedModules
     * @return $this
     */
    public function setAllowedModules(array $allowedModules): self;
}
