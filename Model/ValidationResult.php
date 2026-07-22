<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\ValidationResultInterface;
use Magento\Framework\DataObject;

/**
 * Concrete implementation of ValidationResultInterface.
 * Returned by LicenseValidationService for every API call.
 */
class ValidationResult extends DataObject implements ValidationResultInterface
{
    /**
     * @return bool
     */
    public function getSuccess(): bool
    {
        return (bool) $this->getData(self::SUCCESS);
    }

    /**
     * @param bool $success
     * @return self
     */
    public function setSuccess(bool $success): self
    {
        return $this->setData(self::SUCCESS, $success);
    }

    /**
     * @return string
     */
    public function getCode(): string
    {
        return (string) ($this->getData(self::CODE) ?: self::CODE_SERVER_ERROR);
    }

    /**
     * @param string $code
     * @return self
     */
    public function setCode(string $code): self
    {
        return $this->setData(self::CODE, $code);
    }

    /**
     * @return string
     */
    public function getMessage(): string
    {
        return (string) ($this->getData(self::MESSAGE) ?: '');
    }

    /**
     * @param string $message
     * @return self
     */
    public function setMessage(string $message): self
    {
        return $this->setData(self::MESSAGE, $message);
    }

    /**
     * @return string
     */
    public function getStatus(): string
    {
        return (string) ($this->getData(self::STATUS) ?: 'unknown');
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
     * @return array
     */
    public function getAllowedModules(): array
    {
        $v = $this->getData(self::ALLOWED_MODULES);
        return is_array($v) ? $v : [];
    }

    /**
     * @param array $allowedModules
     * @return self
     */
    public function setAllowedModules(array $allowedModules): self
    {
        return $this->setData(self::ALLOWED_MODULES, $allowedModules);
    }

    /**
     * @return int
     */
    public function getLicenseRevision(): int
    {
        return (int) $this->getData(self::LICENSE_REVISION);
    }

    /**
     * @param int $licenseRevision
     * @return self
     */
    public function setLicenseRevision(int $licenseRevision): self
    {
        return $this->setData(self::LICENSE_REVISION, $licenseRevision);
    }

    /**
     * @return ?string
     */
    public function getPlan(): ?string
    {
        $v = $this->getData(self::PLAN);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $plan
     * @return self
     */
    public function setPlan(?string $plan): self
    {
        return $this->setData(self::PLAN, $plan);
    }

    /**
     * @return int
     */
    public function getMaxDomains(): int
    {
        return (int) $this->getData(self::MAX_DOMAINS);
    }

    /**
     * @param int $maxDomains
     * @return self
     */
    public function setMaxDomains(int $maxDomains): self
    {
        return $this->setData(self::MAX_DOMAINS, $maxDomains);
    }

    /**
     * @return string[]
     */
    public function getProtectedModules(): array
    {
        return (array) ($this->getData(self::PROTECTED_MODULES) ?: []);
    }

    /**
     * @param string[] $protectedModules
     * @return self
     */
    public function setProtectedModules(array $protectedModules): self
    {
        return $this->setData(self::PROTECTED_MODULES, $protectedModules);
    }

    /**
     * @return array
     */
    public function getDomains(): array
    {
        $v = $this->getData(self::DOMAINS);
        return is_array($v) ? $v : [];
    }

    /**
     * @param array $domains
     * @return self
     */
    public function setDomains(array $domains): self
    {
        return $this->setData(self::DOMAINS, $domains);
    }

    /**
     * @return ?string
     */
    public function getExpiresAt(): ?string
    {
        $v = $this->getData(self::EXPIRES_AT);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $expiresAt
     * @return self
     */
    public function setExpiresAt(?string $expiresAt): self
    {
        return $this->setData(self::EXPIRES_AT, $expiresAt);
    }

    /**
     * @return string
     */
    public function getDomain(): string
    {
        return (string) ($this->getData(self::DOMAIN) ?: '');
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
     * @return ?string
     */
    public function getDomainType(): ?string
    {
        $v = $this->getData(self::DOMAIN_TYPE);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $domainType
     * @return self
     */
    public function setDomainType(?string $domainType): self
    {
        return $this->setData(self::DOMAIN_TYPE, $domainType);
    }

    /**
     * @return ?string
     */
    public function getSecret(): ?string
    {
        $v = $this->getData(self::SECRET);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $secret
     * @return self
     */
    public function setSecret(?string $secret): self
    {
        return $this->setData(self::SECRET, $secret);
    }

    /**
     * @return int
     */
    public function getCheckAgainIn(): int
    {
        return (int) ($this->getData(self::CHECK_AGAIN_IN) ?: 86400);
    }

    /**
     * @param int $seconds
     * @return self
     */
    public function setCheckAgainIn(int $seconds): self
    {
        return $this->setData(self::CHECK_AGAIN_IN, $seconds);
    }

    /**
     * @return string
     */
    public function getIssuedAt(): string
    {
        return (string) ($this->getData(self::ISSUED_AT) ?: date('Y-m-d H:i:s'));
    }

    /**
     * @param string $issuedAt
     * @return self
     */
    public function setIssuedAt(string $issuedAt): self
    {
        return $this->setData(self::ISSUED_AT, $issuedAt);
    }

    /**
     * @return string
     */
    public function getSignature(): string
    {
        return (string) ($this->getData(self::SIGNATURE) ?: '');
    }

    /**
     * @param string $signature
     * @return self
     */
    public function setSignature(string $signature): self
    {
        return $this->setData(self::SIGNATURE, $signature);
    }

    /**
     * @return string
     */
    public function getKeyId(): string
    {
        return (string) ($this->getData(self::KEY_ID) ?: 'beds-2026-a');
    }

    /**
     * @param string $keyId
     * @return self
     */
    public function setKeyId(string $keyId): self
    {
        return $this->setData(self::KEY_ID, $keyId);
    }

    /**
     * @return string
     */
    public function getRequestId(): string
    {
        return (string) ($this->getData(self::REQUEST_ID) ?: '');
    }

    /**
     * @param string $requestId
     * @return self
     */
    public function setRequestId(string $requestId): self
    {
        return $this->setData(self::REQUEST_ID, $requestId);
    }
}
