<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Api\Data;

/**
 * Informational domain entry included in successful validation responses so
 * client stores can display which domains are registered to the license.
 *
 * DISPLAY ONLY — deliberately outside the signed field set and never used
 * for any licensing decision on the client. The server remains the sole
 * authority on domain enforcement.
 */
interface DomainInfoInterface
{
    public const DOMAIN            = 'domain';
    public const DOMAIN_TYPE       = 'domain_type';
    public const STATUS            = 'status';
    public const ACTIVATED_AT      = 'activated_at';
    public const LAST_VALIDATED_AT = 'last_validated_at';

    /**
     * @return string
     */
    public function getDomain(): string;

    /**
     * @param string $domain
     * @return $this
     */
    public function setDomain(string $domain): self;

    /**
     * production|staging|local|ip
     *
     * @return string
     */
    public function getDomainType(): string;

    /**
     * @param string $domainType
     * @return $this
     */
    public function setDomainType(string $domainType): self;

    /**
     * active|revoked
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
     * @return string|null
     */
    public function getActivatedAt(): ?string;

    /**
     * @param string|null $activatedAt
     * @return $this
     */
    public function setActivatedAt(?string $activatedAt): self;

    /**
     * @return string|null
     */
    public function getLastValidatedAt(): ?string;

    /**
     * @param string|null $lastValidatedAt
     * @return $this
     */
    public function setLastValidatedAt(?string $lastValidatedAt): self;
}
