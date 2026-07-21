<?php
declare(strict_types=1);

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;
use Magento\Framework\DataObject;

/**
 * Concrete implementation of ValidationResultInterface.
 * Returned by LicenseValidationService for every API call.
 */
class ValidationResult extends DataObject implements ValidationResultInterface
{
    public function getSuccess(): bool
    {
        return (bool) $this->getData(self::SUCCESS);
    }

    public function setSuccess(bool $success): self
    {
        return $this->setData(self::SUCCESS, $success);
    }

    public function getCode(): string
    {
        return (string) ($this->getData(self::CODE) ?: self::CODE_SERVER_ERROR);
    }

    public function setCode(string $code): self
    {
        return $this->setData(self::CODE, $code);
    }

    public function getMessage(): string
    {
        return (string) ($this->getData(self::MESSAGE) ?: '');
    }

    public function setMessage(string $message): self
    {
        return $this->setData(self::MESSAGE, $message);
    }

    public function getStatus(): string
    {
        return (string) ($this->getData(self::STATUS) ?: 'unknown');
    }

    public function setStatus(string $status): self
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getAllowedModules(): array
    {
        $v = $this->getData(self::ALLOWED_MODULES);
        return is_array($v) ? $v : [];
    }

    public function setAllowedModules(array $allowedModules): self
    {
        return $this->setData(self::ALLOWED_MODULES, $allowedModules);
    }

    public function getLicenseRevision(): int
    {
        return (int) $this->getData(self::LICENSE_REVISION);
    }

    public function setLicenseRevision(int $licenseRevision): self
    {
        return $this->setData(self::LICENSE_REVISION, $licenseRevision);
    }

    public function getPlan(): ?string
    {
        $v = $this->getData(self::PLAN);
        return $v !== null ? (string) $v : null;
    }

    public function setPlan(?string $plan): self
    {
        return $this->setData(self::PLAN, $plan);
    }

    public function getDomains(): array
    {
        $v = $this->getData(self::DOMAINS);
        return is_array($v) ? $v : [];
    }

    public function setDomains(array $domains): self
    {
        return $this->setData(self::DOMAINS, $domains);
    }

    public function getExpiresAt(): ?string
    {
        $v = $this->getData(self::EXPIRES_AT);
        return $v !== null ? (string) $v : null;
    }

    public function setExpiresAt(?string $expiresAt): self
    {
        return $this->setData(self::EXPIRES_AT, $expiresAt);
    }

    public function getDomain(): string
    {
        return (string) ($this->getData(self::DOMAIN) ?: '');
    }

    public function setDomain(string $domain): self
    {
        return $this->setData(self::DOMAIN, $domain);
    }

    public function getDomainType(): ?string
    {
        $v = $this->getData(self::DOMAIN_TYPE);
        return $v !== null ? (string) $v : null;
    }

    public function setDomainType(?string $domainType): self
    {
        return $this->setData(self::DOMAIN_TYPE, $domainType);
    }

    public function getSecret(): ?string
    {
        $v = $this->getData(self::SECRET);
        return $v !== null ? (string) $v : null;
    }

    public function setSecret(?string $secret): self
    {
        return $this->setData(self::SECRET, $secret);
    }

    public function getCheckAgainIn(): int
    {
        return (int) ($this->getData(self::CHECK_AGAIN_IN) ?: 86400);
    }

    public function setCheckAgainIn(int $seconds): self
    {
        return $this->setData(self::CHECK_AGAIN_IN, $seconds);
    }

    public function getIssuedAt(): string
    {
        return (string) ($this->getData(self::ISSUED_AT) ?: date('Y-m-d H:i:s'));
    }

    public function setIssuedAt(string $issuedAt): self
    {
        return $this->setData(self::ISSUED_AT, $issuedAt);
    }

    public function getSignature(): string
    {
        return (string) ($this->getData(self::SIGNATURE) ?: '');
    }

    public function setSignature(string $signature): self
    {
        return $this->setData(self::SIGNATURE, $signature);
    }

    public function getKeyId(): string
    {
        return (string) ($this->getData(self::KEY_ID) ?: 'beds-2026-a');
    }

    public function setKeyId(string $keyId): self
    {
        return $this->setData(self::KEY_ID, $keyId);
    }

    public function getRequestId(): string
    {
        return (string) ($this->getData(self::REQUEST_ID) ?: '');
    }

    public function setRequestId(string $requestId): self
    {
        return $this->setData(self::REQUEST_ID, $requestId);
    }
}
