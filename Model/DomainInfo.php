<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\DomainInfoInterface;
use Magento\Framework\DataObject;

/**
 * Informational domain entry in validation responses (display-only).
 */
class DomainInfo extends DataObject implements DomainInfoInterface
{
    /**
     * @return string
     */
    public function getDomain(): string
    {
        return (string) $this->getData(self::DOMAIN);
    }

    /**
     * @param string $domain
     * @return self
     */
    public function setDomain(string $domain): self
    {
        return $this->setData(self::DOMAIN, $domain);
    }

    /**
     * @return string
     */
    public function getDomainType(): string
    {
        return (string) $this->getData(self::DOMAIN_TYPE);
    }

    /**
     * @param string $domainType
     * @return self
     */
    public function setDomainType(string $domainType): self
    {
        return $this->setData(self::DOMAIN_TYPE, $domainType);
    }

    /**
     * @return string
     */
    public function getStatus(): string
    {
        return (string) $this->getData(self::STATUS);
    }

    /**
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @return ?string
     */
    public function getActivatedAt(): ?string
    {
        $v = $this->getData(self::ACTIVATED_AT);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $activatedAt
     * @return self
     */
    public function setActivatedAt(?string $activatedAt): self
    {
        return $this->setData(self::ACTIVATED_AT, $activatedAt);
    }

    /**
     * @return ?string
     */
    public function getLastValidatedAt(): ?string
    {
        $v = $this->getData(self::LAST_VALIDATED_AT);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $lastValidatedAt
     * @return self
     */
    public function setLastValidatedAt(?string $lastValidatedAt): self
    {
        return $this->setData(self::LAST_VALIDATED_AT, $lastValidatedAt);
    }
}
