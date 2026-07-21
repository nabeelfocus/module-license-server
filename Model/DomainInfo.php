<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\DomainInfoInterface;
use Magento\Framework\DataObject;

/**
 * Informational domain entry in validation responses (display-only).
 */
class DomainInfo extends DataObject implements DomainInfoInterface
{
    public function getDomain(): string
    {
        return (string) $this->getData(self::DOMAIN);
    }

    public function setDomain(string $domain): self
    {
        return $this->setData(self::DOMAIN, $domain);
    }

    public function getDomainType(): string
    {
        return (string) $this->getData(self::DOMAIN_TYPE);
    }

    public function setDomainType(string $domainType): self
    {
        return $this->setData(self::DOMAIN_TYPE, $domainType);
    }

    public function getStatus(): string
    {
        return (string) $this->getData(self::STATUS);
    }

    public function setStatus(string $status): self
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getActivatedAt(): ?string
    {
        $v = $this->getData(self::ACTIVATED_AT);
        return $v !== null ? (string) $v : null;
    }

    public function setActivatedAt(?string $activatedAt): self
    {
        return $this->setData(self::ACTIVATED_AT, $activatedAt);
    }

    public function getLastValidatedAt(): ?string
    {
        $v = $this->getData(self::LAST_VALIDATED_AT);
        return $v !== null ? (string) $v : null;
    }

    public function setLastValidatedAt(?string $lastValidatedAt): self
    {
        return $this->setData(self::LAST_VALIDATED_AT, $lastValidatedAt);
    }
}
