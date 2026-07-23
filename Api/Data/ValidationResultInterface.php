<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api\Data;

/**
 * Signed response payload returned by all license API operations.
 *
 * The client verifies the "signature" field (over the canonicalised payload)
 * against the Focus public key bundled inside Focus_Licensing before trusting
 * any value in this DTO.
 *
 * Error codes are prefixed "BL-" (Focus Licensing). The client branches on codes,
 * not on message strings — messages are human-readable and may change.
 */
interface ValidationResultInterface
{
    /* Field name constants */
    public const SUCCESS        = 'success';
    public const CODE           = 'code';
    public const MESSAGE        = 'message';
    public const STATUS         = 'status';
    public const ALLOWED_MODULES = 'allowed_modules';
    public const LICENSE_REVISION = 'license_revision';
    public const PLAN           = 'plan';
    public const MAX_DOMAINS    = 'max_domains';
    public const PROTECTED_MODULES = 'protected_modules';
    public const DOMAINS        = 'domains';
    public const EXPIRES_AT     = 'expires_at';
    public const DOMAIN         = 'domain';
    public const DOMAIN_TYPE    = 'domain_type';
    public const SECRET         = 'secret';
    public const CHECK_AGAIN_IN = 'check_again_in';
    public const ISSUED_AT      = 'issued_at';
    public const SIGNATURE      = 'signature';
    public const KEY_ID         = 'key_id';
    public const REQUEST_ID     = 'request_id';

    /* Result codes */
    public const CODE_OK                  = 'OK';
    public const CODE_INVALID_SIGNATURE   = 'BL-4010';
    public const CODE_TIMESTAMP_SKEW      = 'BL-4011';
    public const CODE_UNKNOWN_KEY         = 'BL-4040';
    public const CODE_SUSPENDED           = 'BL-4030';
    public const CODE_EXPIRED             = 'BL-4031';
    public const CODE_DOMAIN_NOT_FOUND    = 'BL-4032';
    public const CODE_DOMAIN_LIMIT        = 'BL-4033';
    public const CODE_RATE_LIMITED        = 'BL-4290';
    public const CODE_SERVER_ERROR        = 'BL-5000';

    /**
     * Whether the license is valid for this domain at this moment.
     *
     * @return bool
     */
    public function getSuccess(): bool;

    /**
     * @param bool $success
     * @return $this
     */
    public function setSuccess(bool $success): self;

    /**
     * Machine-readable result code ("OK" or "BL-xxxx").
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * @param string $code
     * @return $this
     */
    public function setCode(string $code): self;

    /**
     * Human-readable message suitable for display in the client store admin panel.
     * The server may carry renewal notices here (e.g. "License expires in 14 days").
     *
     * @return string
     */
    public function getMessage(): string;

    /**
     * @param string $message
     * @return $this
     */
    public function setMessage(string $message): self;

    /**
     * License status at validation time: active|suspended|expired|unknown.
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
     * The modules allowed by this license (e.g. ["Focus_KSystem"]).
     *
     * @return string[]
     */
    public function getAllowedModules(): array;

    /**
     * @param string[] $allowedModules
     * @return $this
     */
    public function setAllowedModules(array $allowedModules): self;

    /**
     * Revision of the license row that produced this result. Bumped on every
     * admin change; the client caches it and refreshes when it moves.
     * 0 = no license context (unknown key).
     *
     * @return int
     */
    public function getLicenseRevision(): int;

    /**
     * @param int $licenseRevision
     * @return $this
     */
    public function setLicenseRevision(int $licenseRevision): self;

    /**
     * License plan (YEARLY|MONTHLY|LIFETIME|ENTERPRISE). Informational only,
     * outside the signed field set — never used for enforcement.
     *
     * @return string|null
     */
    public function getPlan(): ?string;

    /**
     * @param string|null $plan
     * @return $this
     */
    public function setPlan(?string $plan): self;

    /**
     * Number of production/IP domain slots the license permits. Informational
     * only, outside the signed field set — the server alone enforces the limit;
     * the client shows it so an admin can see how many slots are left.
     *
     * 0 = not reported.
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
     * Every module Focus sells — the authoritative "this is commercial" list.
     *
     * UNLIKE plan/domains/max_domains this IS part of the signed field set. The
     * client enforces on it, so it must be impossible to shorten or forge: the
     * declaration files that used to carry this fact live on the customer's own
     * disk, where deleting one was enough to slip a module past enforcement.
     *
     * @return string[]
     */
    public function getProtectedModules(): array;

    /**
     * @param string[] $protectedModules
     * @return $this
     */
    public function setProtectedModules(array $protectedModules): self;

    /**
     * Domains registered to this license. Informational only, outside the
     * signed field set — clients display it, never act on it.
     *
     * @return \Focus\LicenseServer\Api\Data\DomainInfoInterface[]
     */
    public function getDomains(): array;

    /**
     * @param \Focus\LicenseServer\Api\Data\DomainInfoInterface[] $domains
     * @return $this
     */
    public function setDomains(array $domains): self;

    /**
     * License expiry (Y-m-d H:i:s UTC). NULL = perpetual.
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
     * Normalised domain this result is bound to (included in signed payload).
     *
     * @return string
     */
    public function getDomain(): string;

    /**
     * @param string $domain
     * @return $this
     */
    public function setDomain(string $domain): self;

    /**
     * Domain classification: production|staging|local|ip.
     *
     * @return string|null
     */
    public function getDomainType(): ?string;

    /**
     * @param string|null $domainType
     * @return $this
     */
    public function setDomainType(?string $domainType): self;

    /**
     * Per-license HMAC secret. Returned only on the first successful activation
     * over TLS. Never returned again — client must store it securely (encrypted).
     *
     * @return string|null
     */
    public function getSecret(): ?string;

    /**
     * @param string|null $secret
     * @return $this
     */
    public function setSecret(?string $secret): self;

    /**
     * Seconds until the client should re-validate. Typically 86400 (one day).
     *
     * @return int
     */
    public function getCheckAgainIn(): int;

    /**
     * @param int $seconds
     * @return $this
     */
    public function setCheckAgainIn(int $seconds): self;

    /**
     * Server UTC time this result was signed. Client offline grace period anchors here.
     *
     * @return string
     */
    public function getIssuedAt(): string;

    /**
     * @param string $issuedAt
     * @return $this
     */
    public function setIssuedAt(string $issuedAt): self;

    /**
     * Base64-encoded signature over the canonicalised signed fields.
     * Client verifies against the public key bundled in Focus_Licensing.
     *
     * @return string
     */
    public function getSignature(): string;

    /**
     * @param string $signature
     * @return $this
     */
    public function setSignature(string $signature): self;

    /**
     * Signing key-pair identifier. Allows future key rotation without client breakage.
     *
     * @return string
     */
    public function getKeyId(): string;

    /**
     * @param string $keyId
     * @return $this
     */
    public function setKeyId(string $keyId): self;

    /**
     * Correlation ID echoed in server logs for cross-system debugging.
     *
     * @return string
     */
    public function getRequestId(): string;

    /**
     * @param string $requestId
     * @return $this
     */
    public function setRequestId(string $requestId): self;
}
