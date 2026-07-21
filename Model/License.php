<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Model;

use Focus\LicenseServer\Api\Data\LicenseInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * License entity model.
 *
 * @method \Focus\LicenseServer\Model\ResourceModel\License getResource()
 */
class License extends AbstractModel implements LicenseInterface
{
    /**
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(\Focus\LicenseServer\Model\ResourceModel\License::class);
    }

    /**
     * @return ?int
     */
    public function getLicenseId(): ?int
    {
        $id = $this->getData(self::LICENSE_ID);
        return $id !== null ? (int) $id : null;
    }

    /**
     * @return string
     */
    public function getLicenseKey(): string
    {
        return (string) $this->getData(self::LICENSE_KEY);
    }

    /**
     * @param string $licenseKey
     * @return self
     */
    public function setLicenseKey(string $licenseKey): self
    {
        return $this->setData(self::LICENSE_KEY, $licenseKey);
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
     * @param string $secret
     * @return self
     */
    public function setSecret(string $secret): self
    {
        return $this->setData(self::SECRET, $secret);
    }

    /**
     * @return string
     */
    public function getLicenseeName(): string
    {
        return (string) $this->getData(self::LICENSEE_NAME);
    }

    /**
     * @param string $name
     * @return self
     */
    public function setLicenseeName(string $name): self
    {
        return $this->setData(self::LICENSEE_NAME, $name);
    }

    /**
     * @return string
     */
    public function getLicenseeEmail(): string
    {
        return (string) $this->getData(self::LICENSEE_EMAIL);
    }

    /**
     * @param string $email
     * @return self
     */
    public function setLicenseeEmail(string $email): self
    {
        return $this->setData(self::LICENSEE_EMAIL, $email);
    }

    /**
     * @return string
     */
    public function getPlan(): string
    {
        return (string) ($this->getData(self::PLAN) ?: self::PLAN_YEARLY);
    }

    /**
     * @param string $plan
     * @return self
     */
    public function setPlan(string $plan): self
    {
        return $this->setData(self::PLAN, $plan);
    }

    /**
     * @return string
     */
    public function getStatus(): string
    {
        return (string) ($this->getData(self::STATUS) ?: self::STATUS_ACTIVE);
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
     * @return int
     */
    public function getMaxDomains(): int
    {
        return (int) ($this->getData(self::MAX_DOMAINS) ?: 1);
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
     * @return ?string
     */
    public function getNotes(): ?string
    {
        $v = $this->getData(self::NOTES);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @param ?string $notes
     * @return self
     */
    public function setNotes(?string $notes): self
    {
        return $this->setData(self::NOTES, $notes);
    }

    /**
     * @return ?string
     */
    public function getCreatedAt(): ?string
    {
        $v = $this->getData(self::CREATED_AT);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @return ?string
     */
    public function getUpdatedAt(): ?string
    {
        $v = $this->getData(self::UPDATED_AT);
        return $v !== null ? (string) $v : null;
    }

    /**
     * @return int
     */
    public function getLicenseRevision(): int
    {
        return max(1, (int) $this->getData(self::LICENSE_REVISION));
    }

    /**
     * @return array
     */
    public function getAllowedModules(): array
    {
        $v = $this->getData('allowed_modules');
        return is_array($v) ? $v : [];
    }

    /**
     * @param array $allowedModules
     * @return self
     */
    public function setAllowedModules(array $allowedModules): self
    {
        return $this->setData('allowed_modules', $allowedModules);
    }

    /**
     * Whether the license is currently active (status = active AND not expired).
     */
    public function isActive(): bool
    {
        if ($this->getStatus() !== self::STATUS_ACTIVE) {
            return false;
        }
        $expiresAt = $this->getExpiresAt();
        if ($expiresAt === null) {
            return true; // perpetual / LIFETIME
        }
        return strtotime($expiresAt) > time();
    }

    /**
     * Days until expiry. Returns null for perpetual licenses. Returns 0 or negative if expired.
     */
    public function daysUntilExpiry(): ?int
    {
        $expiresAt = $this->getExpiresAt();
        if ($expiresAt === null) {
            return null;
        }
        return (int) ceil((strtotime($expiresAt) - time()) / 86400);
    }
}
